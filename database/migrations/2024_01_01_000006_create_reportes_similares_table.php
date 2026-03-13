<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes_similares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_id')->constrained('reportes')->onDelete('cascade');
            $table->foreignId('reporte_relacionado_id')->constrained('reportes')->onDelete('cascade');
            $table->decimal('distancia_metros', 10, 2)->nullable();
            $table->integer('diferencia_tiempo')->nullable();
            $table->decimal('score_similitud', 5, 2)->nullable();
            $table->string('decision_final');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_similares');
    }
};
