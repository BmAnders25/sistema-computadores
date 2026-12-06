<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informes_uso_equipo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->unique()->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('recibido_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resultado_revision', 40);
            $table->json('componentes_novedad')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['resultado_revision', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('informes_uso_equipo');
    }
};
