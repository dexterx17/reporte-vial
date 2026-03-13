<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TipoIncidente;

class TipoIncidenteSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['codigo' => 'deslizamiento', 'sigla' => 'DES', 'nombre' => 'Deslizamiento', 'descripcion' => 'Deslizamiento de tierra o rocas'],
            ['codigo' => 'bloqueo', 'sigla' => 'BLQ', 'nombre' => 'Bloqueo', 'descripcion' => 'Bloqueo de vía'],
            ['codigo' => 'bache', 'sigla' => 'BCH', 'nombre' => 'Bache o daño severo', 'descripcion' => 'Bache o daño severo en la vía'],
            ['codigo' => 'socavon', 'sigla' => 'SOC', 'nombre' => 'Socavón o hundimiento', 'descripcion' => 'Socavón o hundimiento en la vía'],
            ['codigo' => 'drenaje', 'sigla' => 'DRN', 'nombre' => 'Daño en alcantarilla o drenaje', 'descripcion' => 'Daño en alcantarilla o sistema de drenaje'],
            ['codigo' => 'puente', 'sigla' => 'PNT', 'nombre' => 'Daño en puente o paso', 'descripcion' => 'Daño en puente o paso vial'],
            ['codigo' => 'senalizacion', 'sigla' => 'SNL', 'nombre' => 'Señalización dañada o inexistente', 'descripcion' => 'Señalización vial dañada o inexistente'],
            ['codigo' => 'otro', 'sigla' => 'OTR', 'nombre' => 'Otro incidente vial', 'descripcion' => 'Otro tipo de incidente vial'],
        ];

        foreach ($tipos as $tipo) {
            TipoIncidente::firstOrCreate(['codigo' => $tipo['codigo']], $tipo);
        }
    }
}
