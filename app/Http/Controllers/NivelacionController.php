<?php

namespace App\Http\Controllers;

use App\Models\NivelacionIa;
use App\Models\Tarea;
use App\Models\TareaCargada;
use App\Services\MetricasNivelacionService;
use App\Services\GroqNivelacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NivelacionController extends Controller
{
    public function __construct(
        private MetricasNivelacionService $metricas,
        private GroqNivelacionService $groq,
    ) {
        $this->middleware('auth');
    }

    /**
     * Genera una nivelación justo después del import del Excel.
     * Devuelve la vista con tres secciones:
     *   1. Tareas procesadas normalmente
     *   2. Tareas en espera (cliente no existe en el sistema)
     *   3. Sugerencias de nivelación de la IA
     */
    public function generarDesdeImport(array $estadoImport): NivelacionIa
    {
        $resultado = $this->metricas->calcular();
        $metricas  = $resultado['metricas'];
        $umbral    = $resultado['umbral'];

        $sobrecargados = array_column(
            array_filter($metricas, fn($m) => $m['sobrecargado']),
            'asesor_id'
        );

        $sugerencias = [];
        $resumen     = 'Todos los asesores están dentro del umbral de carga. No se requieren reasignaciones.';

        if (!empty($sobrecargados)) {
            $tareasMovibles = $this->metricas->tareasMovibles($sobrecargados);

            // La IA genera las sugerencias de redistribución y el diagnóstico
            $respuestaIa = $this->groq->generarSugerencias($metricas, $tareasMovibles, $umbral, $resultado['promedio']);

            if ($respuestaIa) {
                $sugerencias = $respuestaIa['sugerencias'];

                // PHP completa con greedy las tareas que la IA no alcanzó a mover
                $sugerencias = $this->completarConGreedy($sugerencias, $metricas, $tareasMovibles, $umbral, $resultado['promedio']);
            } else {
                // Fallback: si la IA no responde, greedy resuelve todo
                $sugerencias = $this->metricas->calcularSugerenciasGreedy($metricas, $tareasMovibles, $umbral);
            }

            // Diagnóstico siempre desde la llamada separada — sin IDs de BD en el texto
            $diagnostico = $this->groq->generarDiagnostico($metricas, $umbral, $resultado['promedio']);
            $resumen     = $diagnostico ?? 'Se detectaron asesores con sobrecarga. Se generaron sugerencias de redistribución.';
        }

        // Enriquecer sugerencias con nombres de asesor y tarea para la vista
        $sugerencias = $this->enriquecerSugerencias($sugerencias, $metricas);

        return NivelacionIa::create([
            'generado_por'  => Auth::id(),
            'estado'        => 'pendiente',
            'metricas_antes' => $metricas,
            'sugerencias'   => $sugerencias,
            'resumen_ia'    => $resumen,
            'tareas_movidas' => 0,
        ]);
    }

    /**
     * Muestra el resultado de una nivelación específica.
     */
    public function show($id)
    {
        $nivelacion = NivelacionIa::findOrFail($id);

        // Tareas en espera: siguen en tareas_cargadas porque el cliente no existe
        $enEspera = TareaCargada::selectRaw('cedula, nombre_cliente, COUNT(*) as total_tareas, MIN(fecha) as fecha_min')
            ->groupBy('cedula', 'nombre_cliente')
            ->orderBy('fecha_min')
            ->get();

        return view('nivelacion.resultado', compact('nivelacion', 'enEspera'));
    }

    /**
     * Aplica manualmente las sugerencias seleccionadas por el supervisor.
     */
    public function aplicar(Request $request, $id)
    {
        $nivelacion = NivelacionIa::findOrFail($id);

        if (!in_array($nivelacion->estado, ['pendiente'])) {
            return back()->with('error', 'Esta nivelación ya fue procesada.');
        }

        // IDs de sugerencias que el supervisor marcó
        $seleccionadas = $request->input('sugerencias', []);

        if (empty($seleccionadas)) {
            return back()->with('error', 'Selecciona al menos una sugerencia para aplicar.');
        }

        $sugerencias  = $nivelacion->sugerencias;
        $movidas      = 0;

        DB::beginTransaction();
        try {
            foreach ($sugerencias as &$sugerencia) {
                if (!in_array($sugerencia['tarea_id'], $seleccionadas)) {
                    continue;
                }

                $tarea = Tarea::find($sugerencia['tarea_id']);
                if (!$tarea || $tarea->estado === 'Cumplida' || $tarea->estado === 'Anulada') {
                    $sugerencia['aplicada'] = false;
                    $sugerencia['nota']     = 'Tarea ya no está disponible';
                    continue;
                }

                // Registrar asesor original si es primera transferencia
                if ($tarea->transferida_de === null) {
                    $tarea->transferida_de = $tarea->id_usuario;
                }

                $tarea->id_usuario = $sugerencia['asesor_destino_id'];
                $tarea->save();

                $sugerencia['aplicada'] = true;
                $movidas++;
            }

            // Calcular métricas después de aplicar
            $metricasDespues = $this->metricas->calcular();

            $estado = $movidas === count($seleccionadas) ? 'aplicada' : 'parcial';
            if ($movidas === 0) {
                $estado = 'rechazada';
            }

            $resumenFactual = $this->generarResumenFactual(
                $nivelacion->metricas_antes,
                $metricasDespues['metricas'],
                $movidas
            );

            $nivelacion->update([
                'estado'           => $estado,
                'sugerencias'      => $sugerencias,
                'metricas_despues' => $metricasDespues['metricas'],
                'tareas_movidas'   => $movidas,
                'resumen_ia'       => $resumenFactual,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error aplicando nivelación: ' . $e->getMessage());
            return back()->with('error', 'Error al aplicar las sugerencias: ' . $e->getMessage());
        }

        return redirect()->route('nivelacion.show', $id)
            ->with('success', "{$movidas} tarea(s) reasignada(s) correctamente.");
    }

    /**
     * Rechaza todas las sugerencias sin aplicar ninguna.
     */
    public function rechazar($id)
    {
        $nivelacion = NivelacionIa::findOrFail($id);
        $nivelacion->update(['estado' => 'rechazada']);

        return redirect()->route('nivelacion.show', $id)
            ->with('info', 'Sugerencias rechazadas. Las tareas permanecen sin cambios.');
    }

    /**
     * Valida las sugerencias de la IA y completa con greedy lo que falte.
     *
     * Rechaza individualmente cualquier sugerencia de la IA cuyo destino
     * superaría el umbral (evita crear una nueva sobrecarga). Las tareas
     * rechazadas quedan disponibles para que el greedy las reasigne bien.
     * Después comprueba TODOS los asesores (no solo los originalmente
     * sobrecargados) para detectar sobrecargas que la IA haya creado.
     */
    private function completarConGreedy(array $sugerenciasIa, array $metricas, array $tareasMovibles, float $umbral, float $promedio): array
    {
        $cargaSim = collect($metricas)->keyBy('asesor_id')
            ->map(fn($m) => (float) $m['carga_puntos'])
            ->toArray();

        $sugerenciasAceptadas = [];
        $tareasYaMovidas      = [];

        // Aceptar sugerencias de la IA solo si no superan el promedio en el receptor.
        // Las que lo superan se descartan para que el greedy las distribuya equitativamente.
        foreach ($sugerenciasIa as $s) {
            $nuevaCarga = ($cargaSim[$s['asesor_destino_id']] ?? 0) + $s['puntos'];
            if ($nuevaCarga <= $promedio) {
                $cargaSim[$s['asesor_origen_id']]  -= $s['puntos'];
                $cargaSim[$s['asesor_destino_id']] += $s['puntos'];
                $sugerenciasAceptadas[] = $s;
                $tareasYaMovidas[]      = $s['tarea_id'];
            }
            // Si supera el promedio, el greedy la reasignará respetando la capacidad de cada uno
        }

        // Detectar asesores sobre el promedio DESPUÉS de las sugerencias de la IA
        // (no solo los originalmente marcados — la IA puede haber creado nuevas sobrecargas)
        $aunSobrecargados = array_keys(array_filter(
            $cargaSim,
            fn($carga) => $carga > $promedio
        ));

        if (empty($aunSobrecargados)) {
            return $sugerenciasAceptadas;
        }

        // Tareas no cubiertas por la IA válida (incluye las rechazadas)
        $tareasRestantes = array_values(
            array_filter($tareasMovibles, fn($t) => !in_array($t['tarea_id'], $tareasYaMovidas))
        );

        // Métricas simuladas con cargas actualizadas y sobrecargado correcto
        $metricasSimuladas = collect($metricas)->map(function ($m) use ($cargaSim, $aunSobrecargados) {
            return array_merge($m, [
                'carga_puntos' => $cargaSim[$m['asesor_id']] ?? $m['carga_puntos'],
                'sobrecargado' => in_array($m['asesor_id'], $aunSobrecargados),
            ]);
        })->values()->toArray();

        $sugerenciasGreedy = $this->metricas->calcularSugerenciasGreedy(
            $metricasSimuladas,
            $tareasRestantes,
            $umbral
        );

        return array_merge($sugerenciasAceptadas, $sugerenciasGreedy);
    }

    /**
     * Genera un resumen factual basado en las métricas reales antes y después.
     */
    private function generarResumenFactual(array $antes, array $despues, int $movidas): string
    {
        $mapaAntes    = collect($antes)->keyBy('asesor_id');
        $mapaDespues  = collect($despues)->keyBy('asesor_id');
        $sobrecargadosAntes   = collect($antes)->where('sobrecargado', true);
        $sobrecargadosDespues = collect($despues)->where('sobrecargado', true);

        $partes = ["Se aplicaron {$movidas} reasignación(es)."];

        foreach ($sobrecargadosAntes as $m) {
            $d = $mapaDespues->get($m['asesor_id']);
            if ($d) {
                $diff = $m['carga_puntos'] - $d['carga_puntos'];
                $partes[] = "{$m['nombre']} pasó de {$m['carga_puntos']} a {$d['carga_puntos']} pts (−{$diff} pts).";
            }
        }

        if ($sobrecargadosDespues->isEmpty()) {
            $partes[] = 'El equipo quedó completamente balanceado.';
        } else {
            $nombres  = $sobrecargadosDespues->pluck('nombre')->join(', ');
            $partes[] = "{$nombres} siguen sobre el umbral. Se recomienda una revisión manual adicional.";
        }

        return implode(' ', $partes);
    }

    /**
     * Enriquece las sugerencias con nombres legibles para la vista.
     */
    private function enriquecerSugerencias(array $sugerencias, array $metricas): array
    {
        $mapaAsesores = collect($metricas)->keyBy('asesor_id');
        $idsTareas    = array_column($sugerencias, 'tarea_id');
        $tareas       = Tarea::whereIn('id_tareas', $idsTareas)
            ->with('cliente:id_clientes,nombre_cliente')
            ->get()
            ->keyBy('id_tareas');

        foreach ($sugerencias as &$s) {
            $s['aplicada']           = false;
            $s['tarea_nombre']       = $tareas[$s['tarea_id']]?->nombre ?? 'N/A';
            $s['cliente_nombre']     = $tareas[$s['tarea_id']]?->cliente?->nombre_cliente ?? 'N/A';
            $s['asesor_origen']      = $mapaAsesores[$s['asesor_origen_id']]['nombre'] ?? 'N/A';
            $s['asesor_destino']     = $mapaAsesores[$s['asesor_destino_id']]['nombre'] ?? 'N/A';
        }

        return $sugerencias;
    }
}
