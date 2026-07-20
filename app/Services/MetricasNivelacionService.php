<?php

namespace App\Services;

use App\Models\Tarea;
use App\Models\User;
use Carbon\Carbon;

class MetricasNivelacionService
{
    // Ventana de análisis: tareas pendientes de los últimos N meses
    const MESES_VENTANA = 2;

    /**
     * Calcula la carga por asesor y determina el umbral dinámico.
     *
     * @param  array|null $idsAsesores  Si se pasa, solo calcula para esos IDs
     * @return array  ['metricas' => [...], 'umbral' => float, 'promedio' => float]
     */
    public function calcular(?array $idsAsesores = null): array
    {
        $desde = Carbon::now()->subMonths(self::MESES_VENTANA)->startOfMonth();

        $query = User::where('participa_nivelacion', true)->where('estado', 'Activo');
        if ($idsAsesores) {
            $query->whereIn('id', $idsAsesores);
        }

        $asesores = $query->get();

        $metricas = $asesores->map(function (User $asesor) use ($desde) {
            $tareas = Tarea::where('id_usuario', $asesor->id)
                ->whereIn('estado', ['Pendiente', 'En Proceso'])
                ->where('fecha_facturada', '>=', $desde)
                ->with('cliente:id_clientes,complejidad_calculada,nombre_cliente')
                ->get();

            $cargaPuntos = $tareas->sum(function (Tarea $t) {
                $compCliente = $t->cliente->complejidad_calculada ?? 1;
                return $t->complejidad_tarea * $compCliente;
            });

            $urgentes = $tareas->filter(function (Tarea $t) {
                return $t->fecha_limite &&
                    Carbon::parse($t->fecha_limite)->diffInDays(now(), false) >= 0 &&
                    Carbon::parse($t->fecha_limite)->diffInDays(now(), false) <= 7;
            })->count();

            return [
                'asesor_id'         => $asesor->id,
                'nombre'            => trim($asesor->nombre . ' ' . $asesor->apellido),
                'carga_puntos'      => $cargaPuntos,
                'tareas_pendientes' => $tareas->count(),
                'tareas_urgentes'   => $urgentes,
                'sobrecargado'      => false, // se calcula abajo
            ];
        })->values()->toArray();

        $umbral  = $this->calcularUmbral($metricas);
        $promedio = count($metricas)
            ? round(array_sum(array_column($metricas, 'carga_puntos')) / count($metricas), 1)
            : 0;

        // Marcar quién está sobrecargado
        foreach ($metricas as &$m) {
            $m['sobrecargado'] = $m['carga_puntos'] > $umbral;
        }

        return [
            'metricas' => $metricas,
            'umbral'   => $umbral,
            'promedio' => $promedio,
        ];
    }

    /**
     * Devuelve las tareas pendientes de los asesores sobrecargados,
     * ordenadas por puntos descendente (las más pesadas primero).
     */
    public function tareasMovibles(array $idsAsesoresSobrecargados): array
    {
        $desde = Carbon::now()->subMonths(self::MESES_VENTANA)->startOfMonth();

        return Tarea::whereIn('id_usuario', $idsAsesoresSobrecargados)
            ->whereIn('estado', ['Pendiente', 'En Proceso'])
            ->where('fecha_facturada', '>=', $desde)
            ->with('cliente:id_clientes,nombre_cliente,complejidad_calculada')
            ->get()
            ->map(function (Tarea $t) {
                $compCliente = $t->cliente->complejidad_calculada ?? 1;
                return [
                    'tarea_id'            => $t->id_tareas,
                    'nombre'              => $t->nombre,
                    'asesor_actual_id'    => $t->id_usuario,
                    'complejidad_tarea'   => $t->complejidad_tarea,
                    'complejidad_cliente' => $compCliente,
                    'puntos'              => $t->complejidad_tarea * $compCliente,
                    'fecha_limite'        => $t->fecha_limite,
                    'cliente_nombre'      => $t->cliente->nombre_cliente ?? 'N/A',
                ];
            })
            ->sortByDesc('puntos')
            ->values()
            ->toArray();
    }

    /**
     * Algoritmo greedy: distribuye tareas de asesores sobrecargados entre
     * todos los receptores disponibles apuntando al promedio del equipo.
     *
     * Prioridad receptor: primero el que quede ≤ promedio (distribución equitativa).
     * Fallback: permite hasta umbral para tareas demasiado grandes.
     * Nunca se acepta un destino que ya superaría el umbral.
     */
    public function calcularSugerenciasGreedy(array $metricas, array $tareasMovibles, float $umbral): array
    {
        $n        = count($metricas);
        $promedio = $n > 0 ? array_sum(array_column($metricas, 'carga_puntos')) / $n : 0;

        $cargaSim = collect($metricas)->keyBy('asesor_id')
            ->map(fn($m) => (float) $m['carga_puntos'])
            ->toArray();

        // Receptores: todos los que están bajo el promedio
        $disponibles = collect($metricas)
            ->where('sobrecargado', false)
            ->pluck('asesor_id')
            ->toArray();

        $sugerencias = [];

        foreach ($tareasMovibles as $tarea) {
            $origen = $tarea['asesor_actual_id'];

            if (($cargaSim[$origen] ?? 0) <= $promedio) {
                continue; // Ya está en el promedio, no mover más
            }

            // Primer pase: destino que quede ≤ promedio (repartir equitativamente)
            $mejorDestino = null;
            $menorCarga   = PHP_INT_MAX;

            foreach ($disponibles as $destino) {
                if ($destino === $origen) continue;
                $nuevaCarga = ($cargaSim[$destino] ?? 0) + $tarea['puntos'];
                if ($nuevaCarga <= $promedio && ($cargaSim[$destino] ?? 0) < $menorCarga) {
                    $mejorDestino = $destino;
                    $menorCarga   = $cargaSim[$destino];
                }
            }

            // Segundo pase (fallback): para tareas grandes que no caben bajo promedio
            if ($mejorDestino === null) {
                $menorCarga = PHP_INT_MAX;
                foreach ($disponibles as $destino) {
                    if ($destino === $origen) continue;
                    $nuevaCarga = ($cargaSim[$destino] ?? 0) + $tarea['puntos'];
                    if ($nuevaCarga <= $umbral && ($cargaSim[$destino] ?? 0) < $menorCarga) {
                        $mejorDestino = $destino;
                        $menorCarga   = $cargaSim[$destino];
                    }
                }
            }

            if ($mejorDestino === null) {
                continue; // Ningún receptor puede absorber esta tarea
            }

            $cargaSim[$origen]       -= $tarea['puntos'];
            $cargaSim[$mejorDestino] += $tarea['puntos'];

            $sugerencias[] = [
                'tarea_id'          => $tarea['tarea_id'],
                'asesor_origen_id'  => $origen,
                'asesor_destino_id' => $mejorDestino,
                'puntos'            => $tarea['puntos'],
                'justificacion'     => 'Redistribución para equilibrar la carga del equipo.',
            ];
        }

        return $sugerencias;
    }

    /**
     * Umbral = promedio + 1 desviación estándar.
     * Si hay menos de 2 asesores, usa el promedio * 1.3 como fallback.
     */
    public function calcularUmbral(array $metricas): float
    {
        $puntos = array_column($metricas, 'carga_puntos');
        $n      = count($puntos);

        if ($n < 2) {
            return round(($puntos[0] ?? 0) * 1.3, 1);
        }

        $promedio  = array_sum($puntos) / $n;
        $varianza  = array_sum(array_map(fn($p) => pow($p - $promedio, 2), $puntos)) / $n;
        $desviacion = sqrt($varianza);

        return round($promedio + $desviacion, 1);
    }
}
