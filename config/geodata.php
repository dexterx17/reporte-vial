<?php

return [
    // --- Capa rural (vias_rurales) — configuración original, no modificar ---
    'layer_name' => env('GEODATA_LAYER_NAME', 'vias_rurales'),
    'source_alias' => env('GEODATA_SOURCE_ALIAS', 'geo.tungurahua.vias'),
    'schema' => env('GEODATA_SCHEMA', 'public'),
    'table' => env('GEODATA_TABLE', 'vias_rurales'),
    'geom_column' => env('GEODATA_GEOM_COLUMN', 'geom'),
    'id_column' => env('GEODATA_ID_COLUMN', 'id_via'),
    'nombre_column' => env('GEODATA_NOMBRE_COLUMN', 'nombre'),
    'tipo_column' => env('GEODATA_TIPO_COLUMN', 'tipo'),
    'estado_column' => env('GEODATA_ESTADO_COLUMN', 'estado'),
    'distancia_sobre_via' => env('GEODATA_DISTANCIA_SOBRE_VIA', 30),
    'distancia_cerca_via' => env('GEODATA_DISTANCIA_CERCA_VIA', 100),

    // --- Capa urbana (vias_ambato) — nueva, solo lectura ---
    'urbano' => [
        'layer_name'   => env('GEODATA_URBANO_LAYER_NAME', 'vias_ambato'),
        'schema'       => env('GEODATA_URBANO_SCHEMA', 'geo.tungurahua.vias'),
        'table'        => env('GEODATA_URBANO_TABLE', 'vias_ambato'),
        'geom_column'  => env('GEODATA_URBANO_GEOM_COLUMN', 'geom'),
        'id_column'    => env('GEODATA_URBANO_ID_COLUMN', 'gid'),
        'nombre_column' => env('GEODATA_URBANO_NOMBRE_COLUMN', 'descripcio'),
        'detalle_column' => env('GEODATA_URBANO_DETALLE_COLUMN', 'descrip_ii'),
    ],

    // --- Umbrales de jurisdicción (match-smart / jurisdiccion) ---
    // Si la distancia a la vía rural es <= umbral_rural → HGPT (rural)
    // Si supera umbral_rural pero la distancia urbana es <= umbral_urbano → Municipio
    'umbral_jurisdiccion_rural'  => env('GEODATA_UMBRAL_JURISDICCION_RURAL', 200),
    'umbral_jurisdiccion_urbano' => env('GEODATA_UMBRAL_JURISDICCION_URBANO', 75),
];
