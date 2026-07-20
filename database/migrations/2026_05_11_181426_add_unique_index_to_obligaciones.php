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
        Schema::table('obligaciones', function (Blueprint $table) {
            $table->unique(['cliente_id', 'tipo_obligacion_id', 'periodo'], 'uq_obligacion_tipo_periodo');
            $table->unique(['cliente_id', 'catalogo_servicio_id', 'periodo'], 'uq_obligacion_catalogo_periodo');
        });
    }

    public function down(): void
    {
        Schema::table('obligaciones', function (Blueprint $table) {
            $table->dropUnique('uq_obligacion_tipo_periodo');
            $table->dropUnique('uq_obligacion_catalogo_periodo');
        });
    }
};
