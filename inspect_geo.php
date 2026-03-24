<?php
// Script temporal de diagnóstico — borrar después de usar
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$tablas = [
    'limite_provincial' => 'geo.tungurahua',
    'cantones'          => 'geo.tungurahua',
    'parroquias'        => 'geo.tungurahua',
];

foreach ($tablas as $table => $schema) {
    echo "\n=== $schema.$table ===\n";
    try {
        $cols = Illuminate\Support\Facades\DB::select(
            "SELECT column_name, data_type FROM information_schema.columns
             WHERE table_schema = ? AND table_name = ?
             ORDER BY ordinal_position",
            [$schema, $table]
        );
        foreach ($cols as $c) {
            echo "  - {$c->column_name} ({$c->data_type})\n";
        }
        $cnt = Illuminate\Support\Facades\DB::selectOne(
            "SELECT COUNT(*) AS n FROM \"{$schema}\".\"{$table}\""
        );
        echo "  => Total: {$cnt->n} filas\n";
    } catch (Exception $e) {
        echo "  ERROR: " . $e->getMessage() . "\n";
    }
}
