<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->timestamp('recordatorio_fin_10_enviado_at')->nullable();
            $table->timestamp('recordatorio_fin_5_enviado_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn([
                'recordatorio_fin_10_enviado_at',
                'recordatorio_fin_5_enviado_at',
            ]);
        });
    }
};
