<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TareaCargada;
use App\Models\Tarea;
use App\Models\Cliente;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Carbon\Carbon;
use App\Services\TareaImportService;
use App\Http\Controllers\NivelacionController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;



class TareaCargadaController extends Controller
{

    public function __construct()
    {
        // Permiso para ver tareas cargadas
        $this->middleware('permission:ver-tarea-cargada', ['only' => ['listarTareasCargadas']]);
        // Permiso para crear tareas cargadas (importar desde Excel)
        $this->middleware('permission:importar-exel', ['only' => ['importarExcel']]);
        // Permiso para editar tareas cargadas
        //$this->middleware('permission:editar-tarea-cargada', ['only' => ['editarTareaCargada']]);
        // Permiso para borrar tareas cargadas
        $this->middleware('permission:borrar-tarea-cargada', ['only' => ['eliminarTareaCargada']]);
    }


    public function importarExcel(Request $request)
    {
        $CodigosDeTareasNoPermitidos = [
            '20001', '20002', '20003', '20004', '20005', '20006', '20007', '20008', '20011'
        ]; //codigos que suman 0
        
        $CodigosSinTotal = [
            '10034', '10067', '10078',
        ];
        
        ini_set('max_execution_time', 300); // 5 minutos
        ini_set('memory_limit', '256M');
        
        // Validar el archivo
        $request->validate([
            'archivo' => 'required|mimes:xlsx,xls,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);

        $archivoExcel = $request->file('archivo');
        $rutaTmp = $archivoExcel->getPathname();

        try {
            $tipoLector = IOFactory::identify($rutaTmp);
            $lector = IOFactory::createReader($tipoLector);
            $nivelError = error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
            $spreadsheet = $lector->load($rutaTmp);
            error_reporting($nivelError);
        } catch (\Exception $e) {
            error_reporting($nivelError ?? E_ALL);
            return redirect()->back()->with('error', 'No se pudo leer el archivo Excel: ' . $e->getMessage());
        }

        $hoja = $spreadsheet->getActiveSheet();
        $datos = $hoja->toArray(null, true, true, true);
        
        // Inicializar arrays
        $datosProcesados = [];
        $registrosDuplicados = 0;
        $omitidosCodigo = 0;
        $omitidosCampos = 0;

        // Obtener registros existentes en tareas_cargadas para comparación (trim para evitar espacios)
        $existentes = TareaCargada::select('codigo', 'numfac', 'cedula')
            ->get()
            ->keyBy(function($item) {
                return trim($item->codigo) . '|' . trim($item->numfac) . '|' . trim($item->cedula);
            });

        // Obtener tareas ya creadas para evitar duplicados de importaciones previas
        $tareasExistentes = Tarea::select('nombre', 'numero_factura')
            ->get()
            ->keyBy(function($item) {
                return trim($item->nombre) . '|' . trim($item->numero_factura);
            });

        foreach ($datos as $index => $dato) {
            // Saltar las 4 filas de cabecera del reporte
            if ($index <= 4) {
                continue;
            }

            // Validar campos obligatorios (incluyendo cédula para evitar NULL)
            // Cédula está en columna O, código en F, org en A, numfac en B
            if (empty($dato['A']) || empty($dato['B']) || empty($dato['O']) || empty($dato['F'])) {
                $omitidosCampos++;
                continue;
            }

            // Verificar si el código es prohibido (evita subir comisiones bancarias)
            if (in_array(strtoupper(trim($dato['F'])), $CodigosDeTareasNoPermitidos)) {
                $omitidosCodigo++;
                continue;
            }

            // Verificar duplicados en tareas_cargadas y en tareas ya creadas
            $claveUnica    = trim($dato['F']) . '|' . trim($dato['B']) . '|' . trim($dato['O']);
            $claveTarea    = trim($dato['G']) . '|' . trim($dato['B']);
            if ($existentes->has($claveUnica) || $tareasExistentes->has($claveTarea)) {
                $registrosDuplicados++;
                continue;
            }

            // Procesar fecha (formato DD/MM/YYYY)
            if (!empty($dato['C'])) {
                $fechaParts = explode('/', $dato['C']);
                if (count($fechaParts) === 3) {
                    $dia = str_pad($fechaParts[0], 2, '0', STR_PAD_LEFT);
                    $mes = str_pad($fechaParts[1], 2, '0', STR_PAD_LEFT);
                    $anio = $fechaParts[2];
                    $fecha = "$anio-$mes-$dia";
                } else {
                    $fecha = null;
                }
            } else {
                $fecha = null;
            }

            // Columnas del archivo: H=Cant, I=vacía, J=P/U, K=Dscto, L=Total
            //                       M=Codcli, N=vacía, O=Cédula, P=NombreCliente, Q=Dirección, R=Estado
            $total = (float) $dato['L'];
            $codigo = $dato['F'];

            // Desactivado: el cambio de precios causa inconsistencias con los reportes de cobros
            // if ($codigo === '20012') {
            //     $total = 10;
            // } elseif (in_array($codigo, $CodigosSinTotal)) {
            //     $total = 0;
            // }

            $datosProcesados[] = [
                'org' => $dato['A'],
                'numfac' => $dato['B'],
                'fecha' => $fecha,
                'bo' => $dato['D'],
                'seccion' => $dato['E'],
                'codigo' => $dato['F'],
                'nombre' => $dato['G'],
                'cant' => (float) $dato['H'],
                'p_u' => (float) $dato['J'],
                'dscto' => (float) $dato['K'],
                'total' => $total,
                'codcli' => $dato['M'],
                'cedula' => $dato['O'],
                'nombre_cliente' => $dato['P'],
                'direccion' => $dato['Q'],
                'estado' => $dato['R'],
            ];
        }
        
        $tareasCreadas   = 0;
        $facturasCreadas = 0;

        try {
            DB::beginTransaction();

            // Insertar en lote solo registros no duplicados
            if (!empty($datosProcesados)) {
                TareaCargada::insert($datosProcesados);
            }

            // Procesar tareas cargadas: crear facturas y tareas para clientes existentes
            // Los registros de clientes no encontrados quedan en tareas_cargadas (en espera)
            $importService = app(TareaImportService::class);
            $resultado     = $importService->procesarDesdeDatosImportados($datosProcesados);
            $tareasCreadas   = $resultado['tareas_creadas'];
            $facturasCreadas = $resultado['facturas_creadas'];

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error al importar: ' . $e->getMessage());
        }

        // Vincular tareas recién creadas a sus obligaciones
        $totalVinculadas    = 0;
        $totalSinObligacion = 0;
        $mesesUnicos = collect($datosProcesados)
            ->filter(fn($d) => !empty($d['fecha']))
            ->map(fn($d) => Carbon::parse($d['fecha'])->format('n') . '|' . Carbon::parse($d['fecha'])->format('Y'))
            ->unique()
            ->values();

        foreach ($mesesUnicos as $clave) {
            [$mesFac, $anioFac] = explode('|', $clave);
            \Artisan::call('tareas:vincular-obligaciones', ['mes' => $mesFac, 'anio' => $anioFac]);
            $salida = \Artisan::output();
            if (preg_match('/Tareas vinculadas\s*:\s*(\d+)/u', $salida, $m)) {
                $totalVinculadas += (int) $m[1];
            }
            if (preg_match('/Sin obligaci[oó]n existente:\s*(\d+)/u', $salida, $m)) {
                $totalSinObligacion += (int) $m[1];
            }
        }

        // Generar nivelación IA y redirigir a pantalla de resultado
        try {
            $nivelacionController = app(NivelacionController::class);
            $nivelacion = $nivelacionController->generarDesdeImport([
                'tareas_creadas'   => $tareasCreadas,
                'facturas_creadas' => $facturasCreadas,
                'duplicados'       => $registrosDuplicados,
            ]);

            $sinCliente = count($datosProcesados) - $tareasCreadas;
            $resumen = "Importación completa: {$tareasCreadas} tareas creadas.";
            $resumen .= $sinCliente > 0 ? " {$sinCliente} en espera (cliente no encontrado en el sistema)." : '';

            return redirect()->route('nivelacion.show', $nivelacion->id)
                ->with('import_ok', $resumen);

        } catch (\Exception $e) {
            // Si falla la IA, el import ya fue exitoso — no bloqueamos al usuario
            $sinCliente = count($datosProcesados) - $tareasCreadas;
            $resumen = "Datos importados: {$tareasCreadas} tareas creadas.";
            $resumen .= $sinCliente > 0 ? " {$sinCliente} en espera (cliente no encontrado)." : '';
            $resumen .= " (Nivelación IA no disponible)";
            return redirect()->back()->with('success', $resumen);
        }
    }

    // editar, eliminar e index
    public function listarTareasCargadas(Request $request)
    {
        $query = TareaCargada::select([
            'id',
            'numfac',
            'fecha',
            'nombre_cliente',
            'nombre',
            'cedula',
            'direccion'
        ]);

        // Filtro por búsqueda si existe
        if ($request->filled('busqueda')) {
            $busqueda = $request->input('busqueda');
            $query->where(function ($q) use ($busqueda) {
                $q->where('nombre', 'like', "%{$busqueda}%")
                ->orWhere('nombre_cliente', 'like', "%{$busqueda}%");
            });
        }

        $tareasCargadas = $query->orderBy('id', 'desc')->paginate(11)->appends($request->all()); // mantiene el filtro al paginar

        $usuarios = \App\Models\User::select(['id', 'nombre','apellido'])->get();

        return view('informacion.tareas_cargadas', compact('tareasCargadas', 'usuarios'));
    }



    public function editarTareaCargada(Request $request, $id)
    {
        $tarea = TareaCargada::findOrFail($id);
        
    
        $tarea->update([
            'org' => $request->org,
            'numfac' => $request->numfac,
            'fecha' => $request->fecha,
            'bo' => $request->bo,
            'seccion' => $request->seccion,
            'codigo' => $request->codigo,
            'nombre' => $request->nombre,
            'cant' => $request->cant,
            'p_u' => $request->p_u,
            'dscto' => $request->dscto,
            'total' => $request->total,
            'codcli' => $request->codcli,
            'cedula' => $request->cedula,
            'nombre_cliente' => $request->nombre_cliente,
            'direccion' => $request->direccion,
            'estado' => $request->estado,
        ]);
    
        return redirect()->route('tareas.cargadas')->with('success', 'Tarea actualizada correctamente.');
    }
    
    public function eliminarTareaCargada($id)
    {
        TareaCargada::findOrFail($id)->delete();
        return redirect()->route('tareas.cargadas')->with('success', 'Tarea eliminada correctamente.');
    }

    // eliminacion de tareas que no deberian estar presentes
    
}


  