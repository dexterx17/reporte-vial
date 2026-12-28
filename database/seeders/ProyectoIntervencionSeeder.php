<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProyectoIntervencionSeeder extends Seeder
{
    /**
     * Carga los 13 proyectos de pavimentación del Plan Vial 2026 - HGPT.
     *
     * NOTA: el campo "nombre_via_clave" es la palabra o frase que se usa
     * para localizar la vía en la tabla vias_rurales mediante ILIKE.
     * Si la capa no muestra alguna vía, revisar que "nombre_via_clave"
     * coincida (parcialmente) con la columna "nombre" de vias_rurales.
     */
    public function run(): void
    {
        $intervenciones = [
            [
                'nombre'           => 'VIA MARTINEZ-ATAHUALPA-LIMITE PARROQUIAL-INTERSECCIÓN CANAL LATACUNGA SALCEDO AMBATO (CAMINO REAL)',
                'nombre_via_clave' => 'MARTINEZ-ATAHUALPA',
                'km_tramo'         => 8.5,
                'km_intervencion'  => 8.0,
            ],
            [
                'nombre'           => 'VIA AMBATO - PILLARO (SECTOR LA JUAQUINA-CAPILLA)',
                'nombre_via_clave' => 'IZAMBA',
                'nombre_via_destino' => 'PILLARO',
                'km_tramo'         => 9.0,
                'km_intervencion'  => 9.0,
            ],
            [
                'nombre'           => 'VIA REDONDEL EX COCA COLA-BENITEZ-EL CORTE',
                'nombre_via_clave' => 'REDONDEL',
                'km_tramo'         => 9.5,
                'km_intervencion'  => 1.0,
            ],
            [
                'nombre'           => 'VIA PINLLO - QUISAPINCHA',
                'nombre_via_clave' => 'PINLLO',
                'km_tramo'         => 9.5,
                'km_intervencion'  => 8.5,
            ],
            [
                'nombre'             => 'VIA ULBA RUNTÚN',
                'nombre_via_clave'   => 'BAÑOS',
                'nombre_via_destino' => 'RUNTUN',
                'km_tramo'         => 8.0,
                'km_intervencion'  => 10.7,
            ],
            [
                'nombre'           => 'VIA PELILEO (PURA CREMA) PATATE (PUENTE PATATE)',
                'nombre_via_clave' => 'PURA CREMA',
                'km_tramo'         => 10.0,
                'km_intervencion'  => 6.4,
            ],
            [
                'nombre'           => 'VIA BENITEZ-LLIMPES-SAN VICENTE-QUERO',
                'nombre_via_clave' => 'LLIMPES',
                'km_tramo'         => 9.0,
                'km_intervencion'  => 7.8,
            ],
            [
                'nombre'           => 'VIA CALHUA GRANDE-CALHUA CHICO-SAN JUAN-SAN FRANSISCO-ANGAMARQUILLO-AMBATILLO-PALAMA',
                'nombre_via_clave' => 'CALHUA',
                'km_tramo'         => 5.5,
                'km_intervencion'  => 19.0,
            ],
            [
                'nombre'           => 'VIA CANCHA LA PAZ - HUASINPAMBA',
                'nombre_via_clave' => 'HUASINPAMBA',
                'km_tramo'         => 10.0,
                'km_intervencion'  => 2.7,
            ],
            [
                'nombre'           => 'VIA BARRIO LAS CARMELITAS-ANGAHUANA (UNIÓN VIA J. B. VELA TISALEO)',
                'nombre_via_clave' => 'ANGAHUANA',
                'km_tramo'         => 8.0,
                'km_intervencion'  => 4.0,
            ],
            [
                'nombre'           => 'VIA QUINDIVANA-PASA-TILIVI',
                'nombre_via_clave' => 'TILIVI',
                'km_tramo'         => 7.0,
                'km_intervencion'  => 7.4,
            ],
            [
                'nombre'           => 'VIA ULBA-VIZCAYA - EL TRIUNFO',
                'nombre_via_clave' => 'VIZCAYA',
                'km_tramo'         => 6.0,
                'km_intervencion'  => 18.0,
            ],
            [
                'nombre'           => 'VIA QUINDIVANA-VIAFLORES-MANZANAHUAYCU',
                'nombre_via_clave' => 'VIAFLORES',
                'km_tramo'         => 6.0,
                'km_intervencion'  => 4.5,
            ],
        ];

        $now   = now();
        $rows  = array_map(fn($d) => array_merge($d, [
            'nombre_via_destino' => $d['nombre_via_destino'] ?? null,
            'tipo_intervencion' => 'Pavimentación',
            'anio'              => 2026,
            'activo'            => true,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]), $intervenciones);

        DB::table('proyectos_intervenciones')->insertOrIgnore($rows);

        $this->command->info('✔ ProyectoIntervencionSeeder: ' . count($rows) . ' registros cargados.');
    }
}
