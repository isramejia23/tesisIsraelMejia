<?php

namespace App\Console\Commands;

use App\Models\CatalogoServicio;
use App\Models\Obligacion;
use App\Models\Tarea;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VincularTareasObligaciones extends Command
{
    protected $signature   = 'tareas:vincular-obligaciones
                                {mes  : Mes de facturación (1-12)}
                                {anio : Año de facturación}';

    protected $description = 'Vincula tareas del período a sus obligaciones existentes (no crea obligaciones)';

    private const DIAS_POR_DIGITO = [
        1 => 10, 2 => 12, 3 => 14, 4 => 16,
        5 => 18, 6 => 20, 7 => 22, 8 => 24,
        9 => 26, 0 => 28,
    ];

    public function handle(): int
    {
        $mes  = (int) $this->argument('mes');
        $anio = (int) $this->argument('anio');

        $this->info("Vinculando tareas del mes {$mes}/{$anio}...");

        $idsDeTipos = DB::table('tipos_obligacion')
            ->whereNotNull('catalogo_servicio_id')
            ->whereNull('deleted_at')
            ->pluck('catalogo_servicio_id')
            ->unique();

        $idsDeObligaciones = DB::table('obligaciones')
            ->whereNotNull('catalogo_servicio_id')
            ->pluck('catalogo_servicio_id')
            ->unique();

        $todosIds = $idsDeTipos->merge($idsDeObligaciones)->unique()->values();

        $codigosConObligacion = CatalogoServicio::whereIn('id', $todosIds)
            ->pluck('codigo')
            ->toArray();

        if (empty($codigosConObligacion)) {
            $this->warn('No hay servicios con obligaciones configuradas en la base de datos.');
            return self::SUCCESS;
        }

        $tareas = Tarea::whereYear('fecha_facturada', $anio)
            ->whereMonth('fecha_facturada', $mes)
            ->whereNull('obligacion_id')
            ->whereNotNull('codigo_servicio')
            ->whereIn('codigo_servicio', $codigosConObligacion)
            ->with(['cliente'])
            ->get();

        if ($tareas->isEmpty()) {
            $this->warn('No hay tareas pendientes de vincular para ese período.');
            return self::SUCCESS;
        }

        $this->info("Tareas encontradas sin obligación: {$tareas->count()}");

        $catalogo = CatalogoServicio::whereIn('codigo', $codigosConObligacion)
            ->pluck('id', 'codigo');

        // Mes de la obligación por catalogo_servicio_id (desde tipos_obligacion.mes_vencimiento)
        $mesPorCatalogo = DB::table('tipos_obligacion')
            ->whereNotNull('catalogo_servicio_id')
            ->whereNotNull('mes_vencimiento')
            ->whereNull('deleted_at')
            ->pluck('mes_vencimiento', 'catalogo_servicio_id')
            ->toArray();

        $vinculadas    = 0;
        $sinObligacion = 0;
        $sinCliente    = 0;

        foreach ($tareas as $tarea) {
            $cliente = $tarea->cliente;

            if (!$cliente) {
                $sinCliente++;
                continue;
            }

            $catalogoId = $catalogo[$tarea->codigo_servicio] ?? null;
            if (!$catalogoId) continue;

            $mesFacturacion = (int) Carbon::parse($tarea->fecha_facturada)->month;
            $mesObligacion  = $mesPorCatalogo[$catalogoId] ?? $mesFacturacion;
            $anioObligacion = $anio;

            if ($mesObligacion < $mesFacturacion) {
                $anioObligacion = $anio + 1;
            }

            $periodo = sprintf('%04d-%02d', $anioObligacion, $mesObligacion);

            $obligacion = Obligacion::where('cliente_id', $cliente->id_clientes)
                ->where('periodo', $periodo)
                ->where(function($q) use ($catalogoId) {
                    $q->where('catalogo_servicio_id', $catalogoId)
                      ->orWhereHas('tipoObligacion', fn($q2) => $q2->where('catalogo_servicio_id', $catalogoId));
                })
                ->orderBy('fecha_vencimiento', 'asc')
                ->first();

            if (!$obligacion) {
                $sinObligacion++;
                continue;
            }

            $tarea->update([
                'obligacion_id' => $obligacion->id,
                'fecha_limite'  => $obligacion->fecha_vencimiento,
            ]);

            if ($tarea->estado === 'Cumplida' && $obligacion->estado === 'pendiente') {
                $obligacion->update([
                    'estado'        => 'completada',
                    'completado_en' => $tarea->fecha_cumplida ?? now(),
                ]);
            }

            $vinculadas++;
        }

        $this->info("Tareas vinculadas     : {$vinculadas}");

        if ($sinObligacion > 0) {
            $this->warn("Sin obligación existente: {$sinObligacion} (correr vencimientos:generar primero)");
        }
        if ($sinCliente > 0) {
            $this->warn("Tareas sin cliente válido: {$sinCliente}");
        }

        // Barrido de sincronización: tareas Pendiente cuya obligación ya fue completada
        $sincronizadas = DB::table('tareas')
            ->join('obligaciones', 'obligaciones.id', '=', 'tareas.obligacion_id')
            ->where('tareas.estado', 'Pendiente')
            ->where('obligaciones.estado', 'completada')
            ->whereNotNull('tareas.obligacion_id')
            ->update([
                'tareas.estado'         => 'Cumplida',
                'tareas.fecha_cumplida' => DB::raw('DATE(obligaciones.completado_en)'),
            ]);

        if ($sincronizadas > 0) {
            $this->info("Sincronizadas         : {$sincronizadas} (tareas Pendiente con obligación completada)");
        }

        return self::SUCCESS;
    }
}
