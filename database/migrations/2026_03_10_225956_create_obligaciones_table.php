<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('obligaciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cliente_id')
                  ->constrained('clientes', 'id_clientes')
                  ->cascadeOnDelete();

            // --- Origen de la obligación (uno de los dos, nunca ambos) ---

            // TIPO A — Por régimen: generada automáticamente por el cron mensual
            // a partir del template en tipos_obligacion
            $table->foreignId('tipo_obligacion_id')
                  ->nullable()
                  ->constrained('tipos_obligacion')
                  ->nullOnDelete();

            // TIPO B — Específica del cliente: creada manualmente desde el formulario
            // directamente desde el catálogo de servicios
            $table->foreignId('catalogo_servicio_id')
                  ->nullable()
                  ->constrained('catalogo_servicios')
                  ->nullOnDelete();

            // Solo para TIPO B: periodicidad y día necesarios para que el cron
            // pueda regenerar esta obligación en el siguiente período
            $table->string('periodicidad')->nullable();          // mensual | semestral | anual
            $table->unsignedTinyInteger('dia_vencimiento')->nullable();

            // --- Datos del período ---
            $table->date('fecha_vencimiento')->nullable();
            $table->string('periodo');                           // formato: 2026-04 | 2026-S1 | 2026

            // --- Estado único (reemplaza el boolean completado que fue eliminado) ---
            // pendiente  → no completada, vigente
            // completada → tarea vinculada cumplida o marcada manualmente
            // anulada    → excluida del flujo (cliente no vino, error, etc.)
            $table->enum('estado', ['pendiente', 'completada', 'anulada'])->default('pendiente');
            $table->timestamp('completado_en')->nullable();
            $table->timestamp('generado_en')->useCurrent();

            $table->timestamps();

            // Índices para consultas frecuentes
            $table->index('cliente_id');
            $table->index('estado');
            $table->index('periodo');
            $table->index('fecha_vencimiento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obligaciones');
    }
};
