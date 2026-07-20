<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Tarea;
use App\Models\Obligacion;
use App\Models\Cliente;
use App\Models\User;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:ver-dashboard', ['only' => ['index']]);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $usuario_id = $request->query('usuario_id');
        $year = $request->query('year', date('Y'));
        $month = $request->query('month');

        $applyUserFilter = function ($query) use ($usuario_id) {
            if ($usuario_id) {
                $query->whereHas('cliente', function ($q) use ($usuario_id) {
                    $q->where('id_usuario', $usuario_id);
                });
            }
            return $query;
        };

        // =============================================
        // TAREAS
        // =============================================
        $query = Tarea::whereYear('fecha_facturada', $year);
        $query = $applyUserFilter($query);

        $datos = $query->clone()
            ->selectRaw('MONTH(fecha_facturada) as mes, SUM(total) as ingresos')
            ->groupBy('mes')
            ->orderBy('mes')
            ->get();

        $tiempoPromedio = $query->clone()
            ->whereNotNull('fecha_cumplida')
            ->selectRaw('AVG(DATEDIFF(fecha_cumplida, fecha_facturada)) as dias_promedio')
            ->value('dias_promedio');

        $getTasksQuery = function ($estado) use ($year, $month, $applyUserFilter) {
            $query = Tarea::where('estado', $estado);
            if ($month) {
                if ($estado === 'Cumplida') {
                    $query->whereYear('fecha_cumplida', $year)->whereMonth('fecha_cumplida', $month);
                } else {
                    $query->whereYear('fecha_facturada', $year)->whereMonth('fecha_facturada', $month);
                }
            } else {
                if ($estado === 'Cumplida') {
                    $query->whereYear('fecha_cumplida', $year);
                } else {
                    $query->whereYear('fecha_facturada', $year);
                }
            }
            return $applyUserFilter($query);
        };

        $tareasPendientes = $getTasksQuery('Pendiente')->count();
        $tareasCumplidas  = $getTasksQuery('Cumplida')->count();
        $tareasEnProceso  = $getTasksQuery('En Proceso')->count();

        // =============================================
        // Clientes activos
        // =============================================
        $queryClientes = Cliente::where('estado', 'Activo');
        if ($usuario_id) {
            $queryClientes->where('id_usuario', $usuario_id);
        }
        $clientesActivos = $queryClientes->count();

        // =============================================
        // Cumplimiento de Obligaciones
        // =============================================
        $queryObligaciones = Obligacion::whereYear('fecha_vencimiento', $year);
        if ($month) {
            $queryObligaciones->whereMonth('fecha_vencimiento', $month);
        }
        if ($usuario_id) {
            $queryObligaciones->whereHas('cliente', fn($q) => $q->where('id_usuario', $usuario_id));
        }

        $totalObligaciones       = (clone $queryObligaciones)->count();
        $obligacionesCompletadas = (clone $queryObligaciones)->where('estado', 'completada')->count();
        $obligacionesVencidas    = (clone $queryObligaciones)
            ->where('estado', 'pendiente')
            ->where('fecha_vencimiento', '<', now()->toDateString())
            ->count();
        $porcentajeCumplimiento  = $totalObligaciones > 0
            ? round($obligacionesCompletadas / $totalObligaciones * 100, 1) : 0;

        $obligacionesPorVencer = Obligacion::where('estado', 'pendiente')
            ->whereBetween('fecha_vencimiento', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->when($usuario_id, fn($q) => $q->whereHas('cliente', fn($q2) => $q2->where('id_usuario', $usuario_id)))
            ->count();

        // Cumplimiento mensual para gráfico de barras apiladas
        $cumplimientoMensual = [];
        for ($i = 1; $i <= 12; $i++) {
            $base = Obligacion::whereYear('fecha_vencimiento', $year)->whereMonth('fecha_vencimiento', $i);
            if ($usuario_id) {
                $base->whereHas('cliente', fn($q) => $q->where('id_usuario', $usuario_id));
            }
            $cumplimientoMensual[] = [
                'completadas' => (clone $base)->where('estado', 'completada')->count(),
                'pendientes'  => (clone $base)->where('estado', 'pendiente')->count(),
            ];
        }

        // =============================================
        // Carga Laboral por Asesor
        // =============================================
        $cargaLaboralAsesores = User::select('users.id', 'users.nombre', 'users.apellido')
            ->get()
            ->map(function ($usuario) use ($year, $month) {
                $tareas = Tarea::whereIn('estado', ['Pendiente', 'En Proceso'])
                    ->where('id_usuario', $usuario->id)
                    ->whereYear('fecha_facturada', $year)
                    ->when($month, fn($q) => $q->whereMonth('fecha_facturada', $month))
                    ->with('cliente:id_clientes,complejidad_calculada')
                    ->get();

                $usuario->tareas_activas    = $tareas->count();
                $usuario->carga_complejidad = $tareas->sum(
                    fn($t) => $t->complejidad_tarea * ($t->cliente->complejidad_calculada ?? 1)
                );
                return $usuario;
            })
            ->filter(fn($u) => $u->tareas_activas > 0)
            ->sortByDesc('carga_complejidad')
            ->values();

        // =============================================
        // Rendimiento por asesor
        // =============================================
        $rendimientoAsesores = User::select('users.id', 'users.nombre', 'users.apellido')
            ->withCount(['clientes as clientes_count' => function ($q) {
                $q->where('estado', 'Activo');
            }])
            ->get()
            ->map(function ($usuario) use ($year, $month) {
                $tareasCumplidasQuery = Tarea::where('estado', 'Cumplida')
                    ->whereHas('cliente', function ($q) use ($usuario) {
                        $q->where('id_usuario', $usuario->id);
                    })
                    ->whereYear('fecha_cumplida', $year);
                if ($month) {
                    $tareasCumplidasQuery->whereMonth('fecha_cumplida', $month);
                }
                $usuario->tareas_cumplidas = $tareasCumplidasQuery->count();

                return $usuario;
            })
            ->filter(function ($usuario) {
                return $usuario->tareas_cumplidas > 0 || $usuario->clientes_count > 0;
            })
            ->sortByDesc('tareas_cumplidas')
            ->values();

        $mesesEspañol = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $usuarios = User::all();

        return view('dashboard', compact(
            'datos', 'tiempoPromedio', 'usuarios', 'year', 'usuario_id',
            'tareasPendientes', 'tareasCumplidas', 'tareasEnProceso', 'month', 'mesesEspañol',
            'clientesActivos',
            'porcentajeCumplimiento', 'obligacionesVencidas', 'obligacionesPorVencer',
            'totalObligaciones', 'obligacionesCompletadas',
            'cumplimientoMensual',
            'cargaLaboralAsesores',
            'rendimientoAsesores'
        ));
    }
}
