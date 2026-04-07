<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proyectos_intervenciones', function (Blueprint $table) {
            $table->id();

            // Nombre completo del corredor vial (para mostrar en popups y tablas)
            $table->string('nombre');

            // Palabra clave o fragmento que permite localizar la vía en vias_rurales
            // mediante una consulta ILIKE '%clave%' sobre la columna "nombre".
            // Ejemplo: 'PINLLO' localiza "VIA PINLLO - QUISAPINCHA".
            // Actualizar si el nombre no coincide con los datos de vias_rurales.
            $table->string('nombre_via_clave')->nullable()->index();

            // Tipo de intervención: Pavimentación, Recarpeteo, Mejoramiento, etc.
            $table->string('tipo_intervencion')->default('Pavimentación');

            // Longitud total del tramo vial (km)
            $table->decimal('km_tramo', 8, 2)->nullable();

            // Km efectivos de intervención (puede diferir del tramo total)
            $table->decimal('km_intervencion', 8, 2)->nullable();

            $table->smallInteger('anio')->default(2026);
            $table->boolean('activo')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyectos_intervenciones');
    }
};
