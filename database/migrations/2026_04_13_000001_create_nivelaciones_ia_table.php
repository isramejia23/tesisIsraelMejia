<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nivelaciones_ia', function (Blueprint $table) {
            $table->id();

            // Supervisor que generó la nivelación
            $table->foreignId('generado_por')
                  ->constrained('users', 'id')
                  ->restrictOnDelete();

            // Estado del proceso de nivelación
            // pendiente  → sugerencias generadas, esperando decisión del supervisor
            // aplicada   → todas las sugerencias fueron aplicadas
            // parcial    → se aplicaron algunas sugerencias manualmente
            // rechazada  → el supervisor descartó todas las sugerencias
            $table->enum('estado', ['pendiente', 'aplicada', 'parcial', 'rechazada'])
                  ->default('pendiente');

            // Snapshot de carga por asesor ANTES de aplicar (para métricas y comparación)
            // Formato: [{"asesor_id": 1, "nombre": "...", "carga_pts": 450, "tareas_pendientes": 23}]
            $table->json('metricas_antes');

            // Snapshot DESPUÉS de aplicar (null hasta que se confirme)
            $table->json('metricas_despues')->nullable();

            // Lista completa de sugerencias del agente
            // Formato: [{"tarea_id": 5, "asesor_origen_id": 2, "asesor_destino_id": 3,
            //            "justificacion": "...", "aplicada": false}]
            $table->json('sugerencias');

            // Resumen en lenguaje natural generado por Gemini
            $table->text('resumen_ia')->nullable();

            // Cuántas sugerencias fueron efectivamente aplicadas
            $table->smallInteger('tareas_movidas')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nivelaciones_ia');
    }
};
