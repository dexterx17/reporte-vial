<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Servicio para la capa urbana "vias_ambato".
 *
 * La tabla tiene menos atributos que vias_rurales:
 *   gid, id_vias, descripcio, shape_leng, descrip_ii, shape_le_1, geom
 *
 * Este servicio es de solo lectura y no altera ninguna lógica existente.
 */
class GeoespacialUrbanoService
{
    protected string $schema;
    protected string $table;
    protected string $geomColumn;
    protected string $idColumn;
    protected string $nombreColumn;
    protected string $detalleColumn;
    protected string $layerName;

    public function __construct()
    {
        $cfg = config('geodata.urbano');

        $this->schema        = $cfg['schema'];
        $this->table         = $cfg['table'];
        $this->geomColumn    = $cfg['geom_column'];
        $this->idColumn      = $cfg['id_column'];
        $this->nombreColumn  = $cfg['nombre_column'];
        $this->detalleColumn = $cfg['detalle_column'];
        $this->layerName     = $cfg['layer_name'];
    }

    protected function getQualifiedTable(): string
    {
        return "\"{$this->schema}\".\"{$this->table}\"";
    }

    /**
     * Encuentra la vía urbana más cercana al punto dado.
     *
     * @return array|null  Null si la fuente no está disponible o no hay resultados.
     */
    public function encontrarViaMasCercana(float $latitud, float $longitud): ?array
    {
        $qualifiedTable = $this->getQualifiedTable();
        $geomCol        = $this->geomColumn;
        $idCol          = $this->idColumn;
        $nombreCol      = $this->nombreColumn;
        $detalleCol     = $this->detalleColumn;

        try {
            $result = DB::selectOne("
                SELECT
                    {$idCol}     AS id_via,
                    {$nombreCol} AS nombre,
                    {$detalleCol} AS detalle,
                    ST_Distance(
                        ST_Transform({$geomCol}, 4326)::geography,
                        ST_SetSRID(ST_MakePoint(:longitud, :latitud), 4326)::geography
                    ) AS distancia_metros
                FROM {$qualifiedTable}
                ORDER BY ST_Transform({$geomCol}, 4326)::geography
                      <-> ST_SetSRID(ST_MakePoint(:longitud2, :latitud2), 4326)::geography
                LIMIT 1
            ", [
                'latitud'   => $latitud,
                'longitud'  => $longitud,
                'latitud2'  => $latitud,
                'longitud2' => $longitud,
            ]);
        } catch (\Exception $e) {
            Log::error('GeoespacialUrbanoService: error consultando vía más cercana', [
                'error'    => $e->getMessage(),
                'latitud'  => $latitud,
                'longitud' => $longitud,
            ]);
            return null;
        }

        if (!$result) {
            return null;
        }

        $distancia = (float) $result->distancia_metros;

        return [
            'id_via'          => $result->id_via,
            'nombre'          => $result->nombre,
            'detalle'         => $result->detalle,
            'distancia_metros' => round($distancia, 2),
            'layer_name'      => $this->layerName,
        ];
    }
}
