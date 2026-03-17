<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GeoespacialService
{
    protected string $schema;
    protected string $table;
    protected string $geomColumn;
    protected string $idColumn;
    protected string $nombreColumn;
    protected string $tipoColumn;
    protected string $estadoColumn;
    protected float $distanciaSobreVia;
    protected float $distanciaCercaVia;
    protected string $layerName;

    public function __construct()
    {
        $this->schema = config('geodata.schema', 'public');
        $this->table = config('geodata.table', 'vias_rurales');
        $this->geomColumn = config('geodata.geom_column', 'geom');
        $this->idColumn = config('geodata.id_column', 'id_via');
        $this->nombreColumn = config('geodata.nombre_column', 'nombre');
        $this->tipoColumn = config('geodata.tipo_column', 'tipo');
        $this->estadoColumn = config('geodata.estado_column', 'estado');
        $this->distanciaSobreVia = (float) config('geodata.distancia_sobre_via', 30);
        $this->distanciaCercaVia = (float) config('geodata.distancia_cerca_via', 100);
        $this->layerName = config('geodata.layer_name', 'vias_rurales');
    }

    protected function getQualifiedTable(): string
    {
        $schema = $this->schema;
        $table = $this->table;
        return "\"{$schema}\".\"{$table}\"";
    }

    public function encontrarViaMasCercana(float $latitud, float $longitud): ?array
    {
        $qualifiedTable = $this->getQualifiedTable();
        $geomCol = $this->geomColumn;
        $idCol = $this->idColumn;
        $nombreCol = $this->nombreColumn;
        $tipoCol = $this->tipoColumn;
        $estadoCol = $this->estadoColumn;

        // dd($latitud, $longitud, $qualifiedTable, $geomCol, $idCol, $nombreCol, $tipoCol, $estadoCol);
        //
        // {$tipoCol} as tipo,
        try {
            $result = DB::selectOne("
                SELECT
                    {$idCol} as id_via,
                    {$nombreCol} as nombre,
                    proceso,
                    obra,
                    origen,
                    destino,
                    {$estadoCol} as estado,
                    ST_Distance(
                        ST_Transform({$geomCol}, 4326)::geography,
                        ST_SetSRID(ST_MakePoint(:longitud, :latitud), 4326)::geography
                    ) as distancia_metros
                FROM {$qualifiedTable}
                ORDER BY ST_Transform({$geomCol}, 4326)::geography <-> ST_SetSRID(ST_MakePoint(:longitud2, :latitud2), 4326)::geography
                LIMIT 1
            ", [
                'latitud' => $latitud,
                'longitud' => $longitud,
                'latitud2' => $latitud,
                'longitud2' => $longitud,
            ]);
        } catch (\Exception $e) {
            Log::error('GeoespacialService: Error consultando vía más cercana', [
                'error' => $e->getMessage(),
                'latitud' => $latitud,
                'longitud' => $longitud,
            ]);
            return null;
        }

        if (!$result) {
            return null;
        }

        $distancia = (float) $result->distancia_metros;
        $relacion = $this->calcularRelacion($distancia);

        return [
            'id_via' => $result->id_via,
            'nombre' => $result->nombre,
            'estado' => $result->estado,
            'proceso' => $result->proceso,
            'origen' => $result->origen,
            'destino' => $result->destino,
            'obra' => $result->obra,
            'distancia_metros' => round($distancia, 2),
            'relacion' => $relacion,
            'layer_name' => $this->layerName,
        ];
    }

    public function calcularRelacion(float $distanciaMetros): string
    {
        if ($distanciaMetros <= $this->distanciaSobreVia) {
            return 'sobre_via';
        } elseif ($distanciaMetros <= $this->distanciaCercaVia) {
            return 'cerca_via';
        }
        return 'sin_relacion';
    }
}
