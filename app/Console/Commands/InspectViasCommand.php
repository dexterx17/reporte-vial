<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InspectViasCommand extends Command
{
    protected $signature = 'geodata:inspect-vias';
    protected $description = 'Diagnose and validate the geographic data source for vias_rurales';

    public function handle(): int
    {
        $this->info('=== Diagnóstico de fuente geográfica: vias_rurales ===');
        $this->newLine();

        $this->info('📋 Configuración cargada:');
        $config = [
            'layer_name' => config('geodata.layer_name'),
            'source_alias' => config('geodata.source_alias'),
            'schema' => config('geodata.schema'),
            'table' => config('geodata.table'),
            'geom_column' => config('geodata.geom_column'),
            'id_column' => config('geodata.id_column'),
            'nombre_column' => config('geodata.nombre_column'),
            'tipo_column' => config('geodata.tipo_column'),
            'estado_column' => config('geodata.estado_column'),
        ];

        foreach ($config as $key => $value) {
            $this->line("  {$key}: {$value}");
        }

        $this->newLine();

        $this->info('🔌 Verificando conectividad a PostgreSQL...');
        try {
            DB::connection()->getPdo();
            $this->info('  ✅ Conexión a PostgreSQL exitosa');
        } catch (\Exception $e) {
            $this->error('  ❌ Error de conexión: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->newLine();

        $this->info('🌍 Verificando extensión PostGIS...');
        try {
            $postgisVersion = DB::selectOne("SELECT PostGIS_Version() as version");
            $this->info('  ✅ PostGIS disponible: ' . $postgisVersion->version);
        } catch (\Exception $e) {
            $this->warn('  ⚠️  PostGIS no disponible o no accesible: ' . $e->getMessage());
        }

        $this->newLine();

        $schema = config('geodata.schema');
        $table = config('geodata.table');
        $qualifiedTable = "\"{$schema}\".\"{$table}\"";

        $this->info("📊 Intentando consultar tabla fuente: {$qualifiedTable}");

        try {
            $count = DB::selectOne("SELECT COUNT(*) as total FROM {$qualifiedTable}");
            $this->info("  ✅ Tabla accesible. Total de registros: " . $count->total);
        } catch (\Exception $e) {
            $this->error("  ❌ Error al consultar tabla: " . $e->getMessage());
            $this->warn("  ℹ️  Verifique que la tabla {$qualifiedTable} exista y sea accesible.");
            return self::FAILURE;
        }

        $this->newLine();

        $this->info('📋 Listando columnas principales:');
        try {
            $columns = DB::select("
                SELECT column_name, data_type, udt_name
                FROM information_schema.columns
                WHERE table_schema = ?
                AND table_name = ?
                ORDER BY ordinal_position
            ", [$schema, $table]);

            if (empty($columns)) {
                $this->warn('  No se encontraron columnas.');
            } else {
                foreach ($columns as $col) {
                    $this->line("  - {$col->column_name} ({$col->data_type} / {$col->udt_name})");
                }
            }
        } catch (\Exception $e) {
            $this->warn('  ⚠️  No se pudieron listar columnas: ' . $e->getMessage());
        }

        $this->newLine();

        $geomColumn = config('geodata.geom_column');
        $this->info("📍 Verificando campo geométrico: {$geomColumn}");

        try {
            $geomInfo = DB::selectOne("
                SELECT type, srid
                FROM geometry_columns
                WHERE f_table_schema = ?
                AND f_table_name = ?
                AND f_geometry_column = ?
            ", [$schema, $table, $geomColumn]);

            if ($geomInfo) {
                $this->info("  ✅ Campo geométrico encontrado:");
                $this->line("     Tipo: {$geomInfo->type}");
                $this->line("     SRID: {$geomInfo->srid}");
            } else {
                $this->warn("  ⚠️  No se encontró información del campo geométrico en geometry_columns.");
                $this->warn("     Verifique que el campo '{$geomColumn}' exista y sea de tipo geometry.");
            }
        } catch (\Exception $e) {
            $this->warn('  ⚠️  Error verificando campo geométrico: ' . $e->getMessage());
        }

        $this->newLine();
        $this->info('=== Diagnóstico completado ===');

        return self::SUCCESS;
    }
}
