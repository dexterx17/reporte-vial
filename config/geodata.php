<?php

return [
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
];
