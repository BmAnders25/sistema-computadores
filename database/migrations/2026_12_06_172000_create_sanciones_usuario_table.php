<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanciones_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reserva_id')->nullable()->constrained('reservas')->nullOnDelete();
            $table->foreignId('informe_uso_equipo_id')->nullable()->constrained('informes_uso_equipo')->nullOnDelete();
            $table->foreignId('aplicada_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('levantada_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('tipo', ['temporal', 'definitiva']);
            $table->unsignedSmallInteger('dias')->nullable();
            $table->text('motivo');
            $table->timestamp('aplicada_at');
            $table->timestamp('vence_at')->nullable();
            $table->timestamp('levantada_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'vence_at', 'levantada_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanciones_usuario');
    }
};
