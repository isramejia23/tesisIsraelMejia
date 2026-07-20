<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->bigIncrements('id_facturas');
            $table->string('numero_factura', 50)->unique();
            $table->date('fecha_factura')->nullable();

            $table->foreignId('cliente_id')
                  ->constrained('clientes', 'id_clientes')
                  ->restrictOnDelete();

            $table->decimal('total_factura', 10, 2)->default(0);
            $table->decimal('saldo_pendiente', 10, 2)->default(0);
            $table->enum('estado_pago', ['Pendiente', 'Parcial', 'Pagado'])->default('Pendiente');

            $table->timestamps();

            $table->index('cliente_id');
            $table->index('estado_pago');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas');
    }
};
