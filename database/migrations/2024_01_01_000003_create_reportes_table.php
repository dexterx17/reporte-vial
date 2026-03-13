<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('canal');
            $table->string('telefono');
            $table->string('cedula', 10)->nullable();
            $table->string('nombre');
            $table->foreignId('tipo_reporte_id')->constrained('tipos_incidente');
            $table->text('descripcion');
            $table->dateTime('fecha_reporte');
            $table->decimal('latitud', 10, 7);
            $table->decimal('longitud', 10, 7);
            $table->decimal('precision_ubicacion', 8, 2)->nullable();
            $table->string('estado')->default('pendiente');
            $table->text('fuente_mensaje')->nullable();
            $table->string('hash_deduplicacion')->nullable();
            $table->boolean('revisado')->default(false);
            $table->boolean('requiere_revision')->default(true);
            $table->timestamps();
        });

        // Add PostGIS geometry column only for pgsql
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE reportes ADD COLUMN geom geometry(Point, 4326)');
            DB::statement('CREATE INDEX reportes_geom_idx ON reportes USING GIST(geom)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes');
    }
};
