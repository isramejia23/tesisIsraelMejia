<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id('id_clientes');

            $table->string('nombre_cliente');
            $table->string('cedula_cliente')->unique();
            $table->tinyInteger('digito')->nullable();      // 9no dígito de la cédula (derivado, guardado para performance)
            $table->string('telefono_cliente')->nullable();
            $table->string('email_cliente')->unique();
            $table->string('password');

            $table->foreignId('regimen_id')
                  ->nullable()
                  ->constrained('regimenes')
                  ->nullOnDelete();

            $table->foreignId('id_usuario')
                  ->constrained('users', 'id')
                  ->restrictOnDelete();

            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->string('actividad')->nullable();
            $table->string('direccion')->nullable();
            $table->string('claves')->nullable();            // Credenciales SRI u otros portales
            $table->text('observaciones')->nullable();      // Notas internas del asesor sobre el cliente

            $table->date('fecha_firma')->nullable();
            $table->date('fecha_facturacion')->nullable();
            $table->decimal('saldo', 10, 2)->default(0);

            // Campos para el agente de IA (complejidad calculada con reglas determinísticas)
            $table->tinyInteger('complejidad_calculada')->nullable();
            $table->timestamp('complejidad_calculada_en')->nullable();

            $table->rememberToken();
            $table->timestamps();

            // Índices para consultas frecuentes
            $table->index('id_usuario');
            $table->index('regimen_id');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
