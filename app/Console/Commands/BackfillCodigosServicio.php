<?php

namespace App\Console\Commands;

use App\Models\CatalogoServicio;
use App\Models\Tarea;
use Illuminate\Console\Command;

class BackfillCodigosServicio extends Command
{
    protected $signature   = 'tareas:backfill-codigos {--dry-run : Solo muestra qué cambiaría sin modificar la BD}';
    protected $description = 'Rellena codigo_servicio=NULL en tareas existentes buscando coincidencia de nombre en catalogo_servicios';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $tareas = Tarea::whereNull('codigo_servicio')->get();

        if ($tareas->isEmpty()) {
            $this->info('No hay tareas con codigo_servicio vacío.');
            return self::SUCCESS;
        }

        $this->info("Tareas sin código: {$tareas->count()}");

        $catalogo = CatalogoServicio::all()->keyBy(fn($c) => $this->normalizar($c->nombre));

        $actualizadas  = 0;
        $sinMatch      = 0;

        foreach ($tareas as $tarea) {
            $nombreNorm = $this->normalizar($tarea->nombre);
            $servicio   = $catalogo[$nombreNorm] ?? null;

            if (!$servicio) {
                $sinMatch++;
                if ($dryRun) {
                    $this->warn("  SIN MATCH  id={$tarea->id} nombre=\"{$tarea->nombre}\"");
                }
                continue;
            }

            if ($dryRun) {
                $this->line("  MATCH  id={$tarea->id}  \"{$tarea->nombre}\" → {$servicio->codigo}");
            } else {
                $tarea->update(['codigo_servicio' => $servicio->codigo]);
            }

            $actualizadas++;
        }

        $this->info('---');
        $this->info($dryRun ? 'Simulación (sin cambios en BD):' : 'Resultado:');
        $this->info("  Actualizadas : {$actualizadas}");
        $this->warn("  Sin match    : {$sinMatch}");
        $this->info("  Total        : {$tareas->count()}");

        if (!$dryRun && $actualizadas > 0) {
            $this->line('');
            $this->line('Ahora ejecuta vincular para cada mes afectado:');
            $this->line('  php artisan tareas:vincular-obligaciones {mes} {anio}');
        }

        return self::SUCCESS;
    }

    private function normalizar(string $texto): string
    {
        return preg_replace('/\s+/', ' ', strtolower(trim($texto)));
    }
}
