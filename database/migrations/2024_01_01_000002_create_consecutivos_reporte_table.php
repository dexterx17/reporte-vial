<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consecutivos_reporte', function (Blueprint $table) {
            $table->id();
            $table->integer('anio');
            $table->string('sigla', 10);
            $table->bigInteger('ultimo_consecutivo')->default(0);
            $table->timestamps();
            $table->unique(['anio', 'sigla']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consecutivos_reporte');
    }
};
