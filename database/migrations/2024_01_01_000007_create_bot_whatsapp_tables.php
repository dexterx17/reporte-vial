<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_sesiones_whatsapp', function (Blueprint $table) {
            $table->string('telefono', 20)->primary();
            $table->string('estado', 50)->default('idle');
            $table->unsignedBigInteger('tipo_reporte_id')->nullable();
            $table->string('tipo_reporte_nombre', 100)->nullable();
            $table->double('latitud')->nullable();
            $table->double('longitud')->nullable();
            $table->text('descripcion')->nullable();
            $table->text('media_url')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->text('nombre')->nullable();
            $table->string('cedula', 10)->nullable();
            $table->string('ultimo_message_id', 100)->nullable();
            $table->text('ultimo_error_registro')->nullable();
            $table->integer('intentos_registro')->default(0);
            $table->timestamps();
        });

        Schema::create('bot_mensajes_procesados', function (Blueprint $table) {
            $table->string('message_id', 100)->primary();
            $table->string('telefono', 20)->nullable();
            $table->timestamps();
        });

        // JSONB columns and indexes only for PostgreSQL
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS via_json JSONB NULL');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS duplicados_json JSONB NULL');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS ultimo_error_registro TEXT NULL');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS intentos_registro INTEGER NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS thumbnail_base64 TEXT NULL');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS thumbnail_data_uri TEXT NULL');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS direct_path TEXT NULL');
            DB::statement('ALTER TABLE bot_sesiones_whatsapp ADD COLUMN IF NOT EXISTS media_key_json JSONB NULL');
            DB::statement('CREATE INDEX idx_bot_sesiones_estado ON bot_sesiones_whatsapp (estado)');
            DB::statement('CREATE INDEX idx_bot_mensajes_telefono ON bot_mensajes_procesados (telefono)');
        } else {
            // For MySQL / SQLite: use JSON type instead of JSONB
            Schema::table('bot_sesiones_whatsapp', function (Blueprint $table) {
                $table->json('via_json')->nullable();
                $table->json('duplicados_json')->nullable();
                $table->text('ultimo_error_registro')->nullable();
                $table->integer('intentos_registro')->default(0);
                $table->text('thumbnail_base64')->nullable();
                $table->text('thumbnail_data_uri')->nullable();
                $table->text('direct_path')->nullable();
                $table->json('media_key_json')->nullable();
                $table->index('estado', 'idx_bot_sesiones_estado');
            });
            Schema::table('bot_mensajes_procesados', function (Blueprint $table) {
                $table->index('telefono', 'idx_bot_mensajes_telefono');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_mensajes_procesados');
        Schema::dropIfExists('bot_sesiones_whatsapp');
    }
};
