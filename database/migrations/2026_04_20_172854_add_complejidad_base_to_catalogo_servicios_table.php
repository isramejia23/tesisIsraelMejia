<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('catalogo_servicios', function (Blueprint $table) {
            // Peso base del servicio para cálculo de carga laboral (1=simple, 5=muy complejo).
            // Se copia a tareas.complejidad_tarea al momento de crear la tarea.
            $table->unsignedTinyInteger('complejidad_base')->default(1)->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('catalogo_servicios', function (Blueprint $table) {
            $table->dropColumn('complejidad_base');
        });
    }
};
