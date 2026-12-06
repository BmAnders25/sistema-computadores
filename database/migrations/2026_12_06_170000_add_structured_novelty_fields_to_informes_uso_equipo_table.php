<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('informes_uso_equipo', function (Blueprint $table) {
            $table->string('tipo_novedad', 50)->nullable()->after('resultado_revision');
            $table->string('nivel_gravedad', 20)->nullable()->after('tipo_novedad');
            $table->boolean('marcar_mantenimiento')->default(false)->after('observaciones');
        });
    }

    public function down(): void
    {
        Schema::table('informes_uso_equipo', function (Blueprint $table) {
            $table->dropColumn(['tipo_novedad', 'nivel_gravedad', 'marcar_mantenimiento']);
        });
    }
};
