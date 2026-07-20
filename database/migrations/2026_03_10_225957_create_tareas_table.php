<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tareas', function (Blueprint $table) {
            $table->id('id_tareas');

            $table->foreignId('id_clientes')
                  ->constrained('clientes', 'id_clientes')
                  ->cascadeOnDelete();

            $table->foreignId('id_usuario')
                  ->constrained('users', 'id')
                  ->restrictOnDelete();

            // Asesor original antes de una transferencia (null si nunca fue transferida)
            $table->foreignId('transferida_de')
                  ->nullable()
                  ->constrained('users', 'id')
                  ->nullOnDelete();

            // Factura a la que pertenece esta línea de trabajo
            $table->foreignId('id_factura')
                  ->nullable()
                  ->constrained('facturas', 'id_facturas')
                  ->nullOnDelete();

            // Obligación que esta tarea cubre (null si es servicio puntual sin obligación periódica)
            $table->foreignId('obligacion_id')
                  ->nullable()
                  ->constrained('obligaciones', 'id')
                  ->nullOnDelete();

            // Código del servicio facturado (ej: "10021") — del sistema de facturación.
            // Ancla permanente tarea ↔ catálogo aunque obligacion_id sea null,
            // permite re-vincular la obligación en cualquier momento.
            $table->string('codigo_servicio')->nullable();

            // Fecha límite derivada de la obligación vinculada.
            // Permite calcular urgencia directamente sin join a obligaciones.
            $table->date('fecha_limite')->nullable();

            // Denormalización intencional: evita join con facturas en consultas masivas de reportes
            $table->string('numero_factura');
            $table->date('fecha_facturada');

            $table->string('nombre');
            $table->enum('estado', ['Cumplida', 'En Proceso', 'Pendiente', 'Anulada'])->default('Pendiente');
            $table->date('fecha_cumplida')->nullable();
            $table->string('archivo')->nullable();
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('total', 10, 2);
            $table->text('observacion')->nullable();
            $table->boolean('notificado')->default(false);

            $table->timestamps();

            // Índices para filtros y ordenamientos frecuentes
            $table->index('id_clientes');
            $table->index('id_usuario');
            $table->index('estado');
            $table->index('obligacion_id');
            $table->index('codigo_servicio');
            $table->index('fecha_facturada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas');
    }
};
