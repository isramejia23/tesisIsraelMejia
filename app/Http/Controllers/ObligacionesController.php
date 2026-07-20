<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Obligacion;
use App\Models\Regimen;
use App\Models\TipoObligacion;
use App\Models\CatalogoServicio;
use App\Models\Tarea;
use App\Services\GeneradorVencimientos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ObligacionesController extends Controller // <- renombrado de VencimientosController
{
    protected $calculador;

    public function __construct(GeneradorVencimientos $calculador)
    {
        $this->calculador = $calculador;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $hoy = now();
        $currentMonth = $request->query('month', $hoy->month);
        $currentYear = $request->query('year', $hoy->year);


        $query = Obligacion::with(['cliente' => function($q) {
            $q->with(['usuario', 'regimen']);
        }, 'tipoObligacion', 'catalogoServicio'])
        ->where('estado', '!=', 'anulada')
        ->whereMonth('fecha_vencimiento', $currentMonth)
        ->whereYear('fecha_vencimiento', $currentYear);

        // Filtro por acceso
        if (!$user->can('ver-todas-obligaciones')) {
            $query->whereHas('cliente', function($q) use ($user) {
                $q->where('id_usuario', $user->id);
            });
        }

        // Filtros adicionales
        if ($request->filled('cedula')) {
            $query->where('cedula_cliente', 'LIKE', '%'.$request->cedula.'%');
        }

        if ($request->filled('regimen_id') && $request->regimen_id != 'todos') {
            $query->whereHas('cliente', function($q) use ($request) {
                $q->where('regimen_id', $request->regimen_id);
            });
        }

        // Ordenamiento
        $obligaciones = $query->orderByRaw('ABS(DATEDIFF(fecha_vencimiento, ?))', [$hoy])
            ->orderBy('fecha_vencimiento')
            ->get();

        $regimenes = Regimen::all();

        // Usar las mismas obligaciones filtradas para el calendario
        $obligacionesCalendario = $obligaciones->map(function ($ob) {
            $nombre = $ob->tipoObligacion->nombre ?? ($ob->catalogoServicio->nombre ?? 'Obligación');
            return [
                'id' => $ob->id,
                'titulo' => $nombre . ' - ' . ($ob->cliente->nombre_cliente ?? ''),
                'fecha_vencimiento' => $ob->fecha_vencimiento->format('Y-m-d'),
                'completado' => $ob->estado === 'completada',
                'estado'     => $ob->estado,
                'cliente_nombre' => $ob->cliente->nombre_cliente ?? 'N/A',
                'cliente_telefono' => $ob->cliente->telefono_cliente ?? '',
                'tipo_nombre' => $nombre,
            ];
        });

        return view('vencimientos.index', [
            'hoy' => $hoy,
            'currentMonth' => (int) $currentMonth,
            'currentYear' => (int) $currentYear,
            'mesActual' => Carbon::create($currentYear, $currentMonth)->translatedFormat('F'),
            'anioActual' => $currentYear,
            'regimenes' => $regimenes,
            'filtros' => $request->only(['cedula', 'regimen_id']),
            'obligacionesCalendario' => $obligacionesCalendario,
        ]);
    }

    public function marcarCompletado(Request $request, $id)
    {
        $obligacion = Obligacion::with(['tipoObligacion.servicio', 'catalogoServicio'])->findOrFail($id);
        $fechaCumplida = now()->toDateString();

        $obligacion->update([
            'estado'        => 'completada',
            'completado_en' => now(),
        ]);

        // 1. Marcar Cumplidas las tareas ya vinculadas (obligacion_id seteado)
        $actualizadas = $obligacion->tareas()
            ->whereIn('estado', ['Pendiente', 'En Proceso'])
            ->update([
                'estado'         => 'Cumplida',
                'fecha_cumplida' => $fechaCumplida,
            ]);

        // 2. Vincular y marcar tareas que coincidan por código de servicio + periodo
        //    pero que aún no tengan obligacion_id (tareas no enlazadas todavía)
        $codigoServicio = $obligacion->catalogoServicio?->codigo
            ?? $obligacion->tipoObligacion?->servicio?->codigo;

        if ($codigoServicio && $obligacion->periodo) {
            [$anio, $mes] = explode('-', $obligacion->periodo);

            $noVinculadas = Tarea::where('id_clientes', $obligacion->cliente_id)
                ->where('codigo_servicio', $codigoServicio)
                ->whereNull('obligacion_id')
                ->whereYear('fecha_facturada', $anio)
                ->whereMonth('fecha_facturada', $mes)
                ->whereIn('estado', ['Pendiente', 'En Proceso'])
                ->get();

            foreach ($noVinculadas as $tarea) {
                $tarea->update([
                    'obligacion_id'  => $obligacion->id,
                    'estado'         => 'Cumplida',
                    'fecha_cumplida' => $fechaCumplida,
                ]);
                $actualizadas++;
            }
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Obligación completada']);
        }

        return back()->with('success', 'Obligación marcada como completada para ' . $obligacion->cliente->nombre_cliente);
    }

    public function anularObligacion(Request $request, $id)
    {
        $obligacion = Obligacion::findOrFail($id);

        $obligacion->update([
            'estado' => 'anulada',
        ]);

        // Anular las tareas vinculadas que no estén ya cumplidas
        $obligacion->tareas()
            ->whereNotIn('estado', ['Cumplida', 'Anulada'])
            ->update(['estado' => 'Anulada']);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Obligación anulada']);
        }

        return back()->with('success', 'Obligación anulada exitosamente.');
    }

    /**
     * Genera obligaciones manualmente para el mes/año que elija el usuario.
     */
    public function generarManual(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'mes'  => 'required|integer|min:1|max:12',
            'anio' => 'required|integer|min:2020|max:2100',
        ]);

        $generadas = $this->calculador->generarParaMes(
            (int) $request->mes,
            (int) $request->anio
        );

        return redirect()->route('vencimientos.index')
            ->with('success', "Se generaron {$generadas} obligaciones para " . \Carbon\Carbon::createFromDate($request->anio, $request->mes, 1)->translatedFormat('F Y') . '.');
    }

    /**
     * Devuelve los tipos de obligación de un régimen (JSON para AJAX).
     */
    public function tiposPorRegimen(Regimen $regimen)
    {
        $tipos = TipoObligacion::where('regimen_id', $regimen->id)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'periodicidad', 'mes_vencimiento', 'dia_vencimiento']);

        return response()->json($tipos);
    }

    /**
     * Crea una obligación específica para un cliente (manual, desde catálogo).
     */
    public function crearParaCliente(Request $request, Cliente $cliente)
    {
        $request->validate([
            'obligaciones'                        => 'required|array|min:1',
            'obligaciones.*.catalogo_servicio_id' => 'required|exists:catalogo_servicios,id',
            'obligaciones.*.periodicidad'         => 'required|in:mensual,semestral,anual',
            'obligaciones.*.dia_vencimiento'      => 'required|integer|min:1|max:28',
            'obligaciones.*.mes_vencimiento'      => 'nullable|integer|min:1|max:12',
        ]);

        $hoy = now();
        $creadas = 0;
        $duplicadas = 0;

        foreach ($request->obligaciones as $obData) {
            $dia = (int) $obData['dia_vencimiento'];
            $mesElegido = !empty($obData['mes_vencimiento']) ? (int) $obData['mes_vencimiento'] : null;

            if ($obData['periodicidad'] === 'mensual') {
                $fecha = Carbon::create($hoy->year, $hoy->month, $dia);
                if ($fecha->lt($hoy)) {
                    $fecha->addMonth();
                }
            } elseif ($obData['periodicidad'] === 'semestral') {
                if ($mesElegido) {
                    $fecha = Carbon::create($hoy->year, $mesElegido, $dia);
                    if ($fecha->lt($hoy)) {
                        $fecha->addMonths(6);
                    }
                } else {
                    $mesSemestral = $hoy->month <= 6 ? 6 : 12;
                    $fecha = Carbon::create($hoy->year, $mesSemestral, $dia);
                    if ($fecha->lt($hoy)) {
                        $fecha->addMonths(6);
                    }
                }
            } else { // anual
                $mesAnual = $mesElegido ?? 12;
                $fecha = Carbon::create($hoy->year, $mesAnual, $dia);
                if ($fecha->lt($hoy)) {
                    $fecha->addYear();
                }
            }

            $periodo = $fecha->format('Y-m');

            $existe = Obligacion::where('cliente_id', $cliente->id_clientes)
                ->where('catalogo_servicio_id', $obData['catalogo_servicio_id'])
                ->where('periodo', $periodo)
                ->exists();

            if ($existe) {
                $duplicadas++;
                continue;
            }

            Obligacion::create([
                'cliente_id'           => $cliente->id_clientes,
                'catalogo_servicio_id' => $obData['catalogo_servicio_id'],
                'periodicidad'         => $obData['periodicidad'],
                'dia_vencimiento'      => $dia,
                'fecha_vencimiento'    => $fecha,
                'periodo'              => $periodo,
                'estado'               => 'pendiente',
                'generado_en'          => now(),
            ]);
            $creadas++;
        }

        $msg = $creadas . ' obligación(es) creada(s) exitosamente.';
        if ($duplicadas > 0) {
            $msg .= ' ' . $duplicadas . ' omitida(s) por duplicado.';
        }

        return back()->with('success', $msg);
    }

    public function actualizarObligacion(Request $request, Obligacion $obligacion)
    {
        $request->validate([
            'periodicidad'     => 'required|in:mensual,semestral,anual',
            'dia_vencimiento'  => 'required|integer|min:1|max:28',
            'mes_vencimiento'  => 'nullable|integer|min:1|max:12',
        ]);

        $dia = (int) $request->dia_vencimiento;
        $mesElegido = $request->mes_vencimiento ? (int) $request->mes_vencimiento : null;
        $hoy = now();

        if ($request->periodicidad === 'mensual') {
            $fecha = Carbon::create($hoy->year, $hoy->month, $dia);
            if ($fecha->lt($hoy)) {
                $fecha->addMonth();
            }
        } elseif ($request->periodicidad === 'semestral') {
            if ($mesElegido) {
                $fecha = Carbon::create($hoy->year, $mesElegido, $dia);
                if ($fecha->lt($hoy)) {
                    $fecha->addMonths(6);
                }
            } else {
                $mesSemestral = $hoy->month <= 6 ? 6 : 12;
                $fecha = Carbon::create($hoy->year, $mesSemestral, $dia);
                if ($fecha->lt($hoy)) {
                    $fecha->addMonths(6);
                }
            }
        } else {
            $mesAnual = $mesElegido ?? 12;
            $fecha = Carbon::create($hoy->year, $mesAnual, $dia);
            if ($fecha->lt($hoy)) {
                $fecha->addYear();
            }
        }

        $obligacion->update([
            'periodicidad'      => $request->periodicidad,
            'dia_vencimiento'   => $dia,
            'fecha_vencimiento' => $fecha,
            'periodo'           => $fecha->format('Y-m'),
        ]);

        return back()->with('success', 'Obligación actualizada exitosamente.');
    }

    public function eliminarObligacion(Obligacion $obligacion)
    {
        $obligacion->delete();
        return back()->with('success', 'Obligación eliminada exitosamente.');
    }

    /**
     * Devuelve todos los servicios del catálogo (JSON para AJAX).
     */
    public function catalogoServicios()
    {
        $servicios = CatalogoServicio::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'categoria']);

        return response()->json($servicios);
    }
}