<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyectos_intervenciones', function (Blueprint $table) {
            // Cuando se establece, el JOIN requiere que origen ILIKE nombre_via_clave
            // Y destino ILIKE nombre_via_destino (para segmentos con nombre = 'S/D').
            $table->string('nombre_via_destino')->nullable()->after('nombre_via_clave');
        });
    }

    public function down(): void
    {
        Schema::table('proyectos_intervenciones', function (Blueprint $table) {
            $table->dropColumn('nombre_via_destino');
        });
    }
};
