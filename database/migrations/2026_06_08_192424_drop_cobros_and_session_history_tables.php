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
        Schema::dropIfExists('cobros');
        Schema::dropIfExists('session_history');
    }

    public function down(): void
    {
        Schema::create('cobros', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factura_id');
            $table->decimal('monto', 10, 2);
            $table->date('fecha_pago');
            $table->enum('tipo_pago', ['Efectivo', 'Transferencia', 'Cheque', 'Otro']);
            $table->string('numero_recibo')->nullable();
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();
        });

        Schema::create('session_history', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_email')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('login_at')->nullable();
            $table->timestamp('logout_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
        });
    }
};
