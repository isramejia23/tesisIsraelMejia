<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tipos_obligacion', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');

            $table->foreignId('regimen_id')
                  ->constrained('regimenes')
                  ->cascadeOnDelete();

            // Cada cuándo aplica: mensual | semestral | anual
            // Un solo registro por tipo — el cron genera las instancias reales en obligaciones
            $table->string('periodicidad');

            // Solo para anual: mes en que vence (1-12).
            // Semestral usa siempre enero(1) y julio(7), no necesita este campo.
            // Si es null en anual, hereda mes_vencimiento del régimen.
            $table->unsignedTinyInteger('mes_vencimiento')->nullable();

            // Día fijo de vencimiento para este tipo.
            // Si es null, se calcula por el 9no dígito de la cédula del cliente.
            $table->unsignedTinyInteger('dia_vencimiento')->nullable();

            // Servicio del catálogo que corresponde a este tipo.
            // Permite vincular la obligación con la tarea al importar el Excel
            // usando el código del servicio como puente.
            $table->foreignId('catalogo_servicio_id')
                  ->nullable()
                  ->constrained('catalogo_servicios')
                  ->nullOnDelete();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_obligacion');
    }
};
