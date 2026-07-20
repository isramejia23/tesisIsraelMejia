<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GeneradorVencimientos;

class GenerarVencimientosMensuales extends Command
{
    protected $signature = 'vencimientos:generar {mes?} {anio?}';
    protected $description = 'Genera los vencimientos para el mes actual o el mes/año indicado';

    public function handle(GeneradorVencimientos $generador)
    {
        $mes  = $this->argument('mes')  ? (int) $this->argument('mes')  : (int) now()->month;
        $anio = $this->argument('anio') ? (int) $this->argument('anio') : (int) now()->year;
        $generador->generarParaMes($mes, $anio);
        $this->info("Vencimientos generados para {$mes}/{$anio}.");
    }
}