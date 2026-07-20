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
        Schema::table('tareas', function (Blueprint $table) {
            // Complejidad heredada de catalogo_servicios.complejidad_base al crear la tarea.
            // Puede ajustarse manualmente. Junto con clientes.complejidad_calculada
            // permite que la IA calcule la carga real por asesor.
            $table->unsignedTinyInteger('complejidad_tarea')->default(1)->after('obligacion_id');
        });
    }

    public function down(): void
    {
        Schema::table('tareas', function (Blueprint $table) {
            $table->dropColumn('complejidad_tarea');
        });
    }
};
