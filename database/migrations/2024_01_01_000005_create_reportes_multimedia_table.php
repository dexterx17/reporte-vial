<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes_multimedia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporte_id')->nullable()->constrained('reportes')->onDelete('cascade');
            $table->string('tipo_archivo');
            $table->string('url');
            $table->string('hash')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_multimedia');
    }
};
