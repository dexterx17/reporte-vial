<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pruebas_ollama', function (Blueprint $table) {
            $table->id();
            $table->timestampTz('fecha_prueba')->useCurrent();
            $table->text('caso_prueba')->nullable();
            $table->text('workflow_name')->nullable();
            $table->text('modelo');

            $table->text('mensaje_usuario')->nullable();
            $table->text('tipo_incidente')->nullable();
            $table->text('estado')->nullable();
            $table->text('via_cercana')->nullable();
            $table->boolean('tiene_foto')->nullable();
            $table->boolean('necesita_confirmacion')->nullable();

            $table->text('respuesta')->nullable();
            $table->text('observacion')->nullable();

            $table->decimal('total_s', 10, 2)->nullable();
            $table->decimal('load_s', 10, 2)->nullable();
            $table->decimal('prompt_s', 10, 2)->nullable();
            $table->decimal('gen_s', 10, 2)->nullable();
            $table->integer('prompt_tokens')->nullable();
            $table->integer('output_tokens')->nullable();
            $table->decimal('tokens_por_segundo', 10, 2)->nullable();

            $table->jsonb('request_json')->nullable();
            $table->jsonb('response_json')->nullable();

            $table->timestampTz('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX idx_pruebas_ollama_fecha ON pruebas_ollama (fecha_prueba DESC)');
            DB::statement('CREATE INDEX idx_pruebas_ollama_modelo ON pruebas_ollama (modelo)');
            DB::statement('CREATE INDEX idx_pruebas_ollama_caso ON pruebas_ollama (caso_prueba)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pruebas_ollama');
    }
};
