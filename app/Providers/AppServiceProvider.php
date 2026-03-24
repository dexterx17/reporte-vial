<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // PostGIS vive en el schema 'public'; forzamos que esté siempre en el
        // search_path independientemente de cómo esté configurado DB_SCHEMA.
        DB::connection('pgsql')->listen(function () {});
        DB::connection('pgsql')->getPdo()->exec(
            'SET search_path TO "geo.tungurahua.vias", "geo.tungurahua", public'
        );
    }
}
