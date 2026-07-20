<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Regimen;
use App\Models\CatalogoServicio;
use App\Models\TipoObligacion;

class DatabaseUpdateSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================================================
        // 1. REGÍMENES
        // Requiere: nada previo
        // =====================================================================
        $regimenes = [
            ['nombre' => 'Mensual',            'periodicidad' => 'mensual',   'mes_vencimiento' => null, 'dia_fijo' => null],
            ['nombre' => 'Semestral',           'periodicidad' => 'semestral', 'mes_vencimiento' => null, 'dia_fijo' => null],
            ['nombre' => 'Negocio Popular',     'periodicidad' => 'anual',     'mes_vencimiento' => 3,    'dia_fijo' => null],
            ['nombre' => 'Rimpe Emprendedor',   'periodicidad' => 'anual',     'mes_vencimiento' => 3,    'dia_fijo' => null],
            ['nombre' => 'Rimpe',               'periodicidad' => 'anual',     'mes_vencimiento' => 3,    'dia_fijo' => null],
            ['nombre' => 'Contable',            'periodicidad' => 'anual',     'mes_vencimiento' => 4,    'dia_fijo' => null],
            ['nombre' => 'Agrícola',            'periodicidad' => 'anual',     'mes_vencimiento' => 5,    'dia_fijo' => null],
            ['nombre' => 'Sin Régimen',         'periodicidad' => 'mensual',   'mes_vencimiento' => null, 'dia_fijo' => null],
        ];

        foreach ($regimenes as $data) {
            Regimen::updateOrCreate(['nombre' => $data['nombre']], $data);
        }

        // =====================================================================
        // 2. TIPOS DE OBLIGACIÓN
        // Requiere: regímenes (paso 1) y catálogo cargado (SeederCatalogoServicios)
        // Solo se crean los templates base — los admins pueden añadir más desde la UI.
        // Los códigos deben coincidir con los que llegan en el Excel de facturación.
        // =====================================================================

        // Régimen Mensual → Asesoría mensual (códigos 10021-10032 del catálogo)
        // Usamos 10021 (ASESORIA ENERO N/C) como servicio representativo mensual
        $regMensual   = Regimen::where('nombre', 'Mensual')->first();
        $servMensual  = CatalogoServicio::where('codigo', '10021')->first();
        if ($regMensual && $servMensual) {
            TipoObligacion::updateOrCreate(
                ['regimen_id' => $regMensual->id, 'catalogo_servicio_id' => $servMensual->id],
                [
                    'nombre'       => 'Asesoría Mensual',
                    'periodicidad' => 'mensual',
                ]
            );
        }

        // Régimen Semestral → IVA semestral microempresas (10070/10071)
        $regSemestral  = Regimen::where('nombre', 'Semestral')->first();
        $servSemestral = CatalogoServicio::where('codigo', '10070')->first(); // IVA PRIMER SEMESTRE
        if ($regSemestral && $servSemestral) {
            TipoObligacion::updateOrCreate(
                ['regimen_id' => $regSemestral->id, 'catalogo_servicio_id' => $servSemestral->id],
                [
                    'nombre'          => 'IVA Semestral',
                    'periodicidad'    => 'semestral',
                ]
            );
        }

        // Régimen Negocio Popular → Impuesto a la Renta anual (10017)
        $regNegPop   = Regimen::where('nombre', 'Negocio Popular')->first();
        $servRenta   = CatalogoServicio::where('codigo', '10017')->first(); // ASESORIA IMPUESTO A LA RENTA
        if ($regNegPop && $servRenta) {
            TipoObligacion::updateOrCreate(
                ['regimen_id' => $regNegPop->id, 'catalogo_servicio_id' => $servRenta->id],
                [
                    'nombre'          => 'Impuesto a la Renta Anual',
                    'periodicidad'    => 'anual',
                    'mes_vencimiento' => 3,
                ]
            );
        }

        // Régimen Contable → Impuesto a la Renta anual (10017) — vence en abril
        $regContable = Regimen::where('nombre', 'Contable')->first();
        if ($regContable && $servRenta) {
            TipoObligacion::updateOrCreate(
                ['regimen_id' => $regContable->id, 'catalogo_servicio_id' => $servRenta->id],
                [
                    'nombre'          => 'Impuesto a la Renta Anual',
                    'periodicidad'    => 'anual',
                    'mes_vencimiento' => 4,
                ]
            );
        }
    }
}