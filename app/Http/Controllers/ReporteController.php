<?php

namespace App\Http\Controllers;

use App\Models\Tarea;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReporteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:ver-tareas-avanzado');
    }

    public function generarReporte(Request $request)
    {
        $fechaDesde = $request->query('fecha_desde');
        $fechaHasta = $request->query('fecha_hasta');
        $asesorId = $request->query('asesor_id');
        $estado = $request->query('estado');

        $query = Tarea::with('cliente', 'cliente.usuario');

        if (!$request->user()->can('ver-todas-tareas')) {
            $query->where('id_usuario', $request->user()->id);
        }

        if ($fechaDesde) {
            $query->where('fecha_facturada', '>=', $fechaDesde);
        }
        if ($fechaHasta) {
            $query->where('fecha_facturada', '<=', $fechaHasta);
        }
        if ($estado) {
            $query->where('estado', $estado);
        }
        if ($asesorId) {
            $query->where('id_usuario', $asesorId);
        }

        $tareas = $query->orderBy('fecha_facturada', 'desc')->get();

        $pdf = Pdf::loadView('tareas.reporte_pdf', compact('tareas'));

        return $pdf->stream('reporte_tareas.pdf');
    }

    public function generarReporteAgrupado(Request $request)
    {
        $fechaDesde = $request->query('fecha_desde');
        $fechaHasta = $request->query('fecha_hasta');
        $estado = $request->query('estado');

        $query = Tarea::with(['cliente.usuario', 'usuario']);

        if (!$request->user()->can('ver-todas-tareas')) {
            $query->where('id_usuario', $request->user()->id);
        }

        if ($fechaDesde) {
            $query->where('fecha_facturada', '>=', $fechaDesde);
        }
        if ($fechaHasta) {
            $query->where('fecha_facturada', '<=', $fechaHasta);
        }
        if ($estado) {
            $query->where('estado', $estado);
        }

        $tareas = $query->orderBy('fecha_facturada', 'desc')->get();

        $tareasAgrupadas = $tareas->groupBy(function ($tarea) {
            if ($tarea->usuario) {
                return $tarea->usuario->nombre . ' ' . $tarea->usuario->apellido;
            }
            return 'Sin Asignar';
        });

        $pdf = Pdf::loadView('tareas.reporte_asesores_pdf', compact('tareasAgrupadas'));

        return $pdf->stream('reporte_tareas_asesores.pdf');
    }

    public function exportarExcelConPagos(Request $request)
    {
        $fechaDesde = $request->query('fecha_desde');
        $fechaHasta = $request->query('fecha_hasta');
        $estado     = $request->query('estado');

        $query = Tarea::with(['cliente.usuario', 'usuario', 'factura']);

        if (!$request->user()->can('ver-todas-tareas')) {
            $query->where('id_usuario', $request->user()->id);
        }

        if ($fechaDesde) {
            $query->where('fecha_facturada', '>=', $fechaDesde);
        }
        if ($fechaHasta) {
            $query->where('fecha_facturada', '<=', $fechaHasta);
        }
        if ($estado) {
            $query->where('estado', $estado);
        }

        $tareas = $query->orderBy('fecha_facturada', 'desc')->get();

        $tareasAgrupadas = $tareas->groupBy(function ($tarea) {
            if ($tarea->usuario) {
                return $tarea->usuario->nombre . ' ' . $tarea->usuario->apellido;
            }
            return 'Sin Asignar';
        });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $row = 1;

        foreach ($tareasAgrupadas as $asesor => $grupoTareas) {
            $sheet->setCellValue("A{$row}", "Asesor: $asesor");
            $row++;

            $sheet->setCellValue("A{$row}", "Fecha Facturada");
            $sheet->setCellValue("B{$row}", "Número de Factura");
            $sheet->setCellValue("C{$row}", "Cliente");
            $sheet->setCellValue("D{$row}", "Monto Facturado");
            $sheet->setCellValue("E{$row}", "Tareas Incluidas");
            $sheet->setCellValue("F{$row}", "Estados de Tareas");
            $row++;

            $facturasUnicas = $grupoTareas->unique('numero_factura');

            foreach ($facturasUnicas as $tarea) {
                $factura = $tarea->factura;
                $montoFacturado = $factura->total_factura ?? $tarea->total ?? 0;

                $tareasFactura = $factura ? $factura->tarea : collect([$tarea]);
                $nombresTareas = $tareasFactura->pluck('nombre')->implode(', ');
                $estadosTareas = $tareasFactura->pluck('estado')->implode(', ');

                $sheet->setCellValue("A{$row}", $tarea->fecha_facturada);
                $sheet->setCellValue("B{$row}", $tarea->numero_factura);
                $sheet->setCellValue("C{$row}", $tarea->cliente->nombre_cliente ?? 'Sin Cliente');
                $sheet->setCellValue("D{$row}", number_format($montoFacturado, 2));
                $sheet->setCellValue("E{$row}", $nombresTareas);
                $sheet->setCellValue("F{$row}", $estadosTareas);
                $row++;
            }

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'reporte_tareas_con_facturacion.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), $fileName);
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }

    public function exportarExcelAgrupado(Request $request)
    {
        $fechaDesde = $request->query('fecha_desde');
        $fechaHasta = $request->query('fecha_hasta');
        $estado = $request->query('estado');

        $query = Tarea::with(['cliente.usuario', 'usuario']);

        if (!$request->user()->can('ver-todas-tareas')) {
            $query->where('id_usuario', $request->user()->id);
        }

        if ($fechaDesde) {
            $query->where('fecha_facturada', '>=', $fechaDesde);
        }
        if ($fechaHasta) {
            $query->where('fecha_facturada', '<=', $fechaHasta);
        }
        if ($estado) {
            $query->where('estado', $estado);
        }

        $tareas = $query->orderBy('fecha_facturada', 'desc')->get();

        $tareasAgrupadas = $tareas->groupBy(function ($tarea) {
            if ($tarea->usuario) {
                return $tarea->usuario->nombre . ' ' . $tarea->usuario->apellido;
            }
            return 'Sin Asignar';
        });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $row = 1;

        foreach ($tareasAgrupadas as $asesor => $grupoTareas) {
            $sheet->setCellValue("A{$row}", "Asesor: $asesor");
            $row++;

            $sheet->setCellValue("A{$row}", "Fecha Facturada");
            $sheet->setCellValue("B{$row}", "Numero de factura");
            $sheet->setCellValue("C{$row}", "Trabajo");
            $sheet->setCellValue("D{$row}", "Cliente");
            $sheet->setCellValue("E{$row}", "Estado");
            $sheet->setCellValue("F{$row}", "Precio Unitario");
            $sheet->setCellValue("G{$row}", "Cantidad");
            $sheet->setCellValue("H{$row}", "total");
            $row++;

            foreach ($grupoTareas as $tarea) {
                $sheet->setCellValue("A{$row}", $tarea->fecha_facturada);
                $sheet->setCellValue("B{$row}", $tarea->numero_factura);
                $sheet->setCellValue("C{$row}", $tarea->nombre);
                $sheet->setCellValue("D{$row}", $tarea->cliente->nombre_cliente);
                $sheet->setCellValue("E{$row}", $tarea->estado);
                $sheet->setCellValue("F{$row}", $tarea->precio_unitario);
                $sheet->setCellValue("G{$row}", $tarea->cantidad);
                $sheet->setCellValue("H{$row}", $tarea->total);
                $row++;
            }

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'reporte_tareas_asesores.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), $fileName);
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }

    public function exportarExcelPorFechaCumplida(Request $request)
    {
        $fechaDesde = $request->query('fecha_desde');
        $fechaHasta = $request->query('fecha_hasta');
        $estado     = $request->query('estado');

        $query = Tarea::with(['cliente.usuario', 'usuario', 'factura'])
            ->whereNotNull('fecha_cumplida');

        if (!$request->user()->can('ver-todas-tareas')) {
            $query->where('id_usuario', $request->user()->id);
        }

        if ($fechaDesde) {
            $query->where('fecha_cumplida', '>=', $fechaDesde);
        }
        if ($fechaHasta) {
            $query->where('fecha_cumplida', '<=', $fechaHasta);
        }
        if ($estado) {
            $query->where('estado', $estado);
        }

        $tareas = $query->orderBy('fecha_cumplida', 'desc')->get();

        $tareasAgrupadas = $tareas->groupBy(function ($tarea) {
            if ($tarea->usuario) {
                return $tarea->usuario->nombre . ' ' . $tarea->usuario->apellido;
            }
            return 'Sin Asignar';
        });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $row = 1;

        foreach ($tareasAgrupadas as $asesor => $grupoTareas) {
            $sheet->setCellValue("A{$row}", "Asesor: $asesor");
            $row++;

            $sheet->setCellValue("A{$row}", "Fecha Cumplida");
            $sheet->setCellValue("B{$row}", "Fecha Facturada");
            $sheet->setCellValue("C{$row}", "Número de Factura");
            $sheet->setCellValue("D{$row}", "Cliente");
            $sheet->setCellValue("E{$row}", "Monto Facturado");
            $sheet->setCellValue("F{$row}", "Tareas Incluidas");
            $sheet->setCellValue("G{$row}", "Estados de Tareas");
            $row++;

            $facturasUnicas = $grupoTareas->unique('numero_factura');

            foreach ($facturasUnicas as $tarea) {
                $factura = $tarea->factura;
                $montoFacturado = $factura->total_factura ?? $tarea->total ?? 0;

                $tareasFactura = $factura ? $factura->tarea : collect([$tarea]);
                $nombresTareas = $tareasFactura->pluck('nombre')->implode(', ');
                $estadosTareas = $tareasFactura->pluck('estado')->implode(', ');

                $sheet->setCellValue("A{$row}", $tarea->fecha_cumplida);
                $sheet->setCellValue("B{$row}", $tarea->fecha_facturada);
                $sheet->setCellValue("C{$row}", $tarea->numero_factura);
                $sheet->setCellValue("D{$row}", $tarea->cliente->nombre_cliente ?? 'Sin Cliente');
                $sheet->setCellValue("E{$row}", number_format($montoFacturado, 2));
                $sheet->setCellValue("F{$row}", $nombresTareas);
                $sheet->setCellValue("G{$row}", $estadosTareas);
                $row++;
            }

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'reporte_tareas_por_fecha_cumplida.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), $fileName);
        $writer->save($tempFile);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }
}
