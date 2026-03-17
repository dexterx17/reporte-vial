<?php

namespace App\Services;

use App\Models\Reporte;
use App\Models\ReporteGeografico;
use App\Models\ReporteMultimedia;
use App\Models\TipoIncidente;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReporteService
{
    public function __construct(
        protected GeoespacialService $geoespacialService,
        protected DeduplicacionService $deduplicacionService
    ) {}

    public function crearReporte(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $tipoIncidente = TipoIncidente::findOrFail($data['tipo_reporte_id']);

            $codigo = $this->generarCodigo($tipoIncidente);

            $viaInfo = $this->geoespacialService->encontrarViaMasCercana(
                (float) $data['latitud'],
                (float) $data['longitud']
            );

            $reporte = Reporte::create([
                'codigo' => $codigo,
                'canal' => $data['canal'],
                'telefono' => $data['telefono'],
                'cedula' => $data['cedula'] ?? null,
                'nombre' => $data['nombre'],
                'tipo_reporte_id' => $data['tipo_reporte_id'],
                'descripcion' => $data['descripcion'],
                'fecha_reporte' => Carbon::now(),
                'latitud' => $data['latitud'],
                'longitud' => $data['longitud'],
                'precision_ubicacion' => $data['precision_ubicacion'] ?? null,
                'estado' => 'pendiente',
                'fuente_mensaje' => $data['fuente_mensaje'] ?? null,
                'revisado' => false,
                'requiere_revision' => true,
            ]);

            // Set geometry using PostGIS (only for pgsql)
            if (DB::getDriverName() === 'pgsql') {
                DB::statement(
                    "UPDATE reportes SET geom = ST_SetSRID(ST_MakePoint(:longitud, :latitud), 4326) WHERE id = :id",
                    ['longitud' => $data['longitud'], 'latitud' => $data['latitud'], 'id' => $reporte->id]
                );
            }

            if ($viaInfo) {
                ReporteGeografico::create([
                    'reporte_id' => $reporte->id,
                    'layer_name' => $viaInfo['layer_name'],
                    'feature_id' => $viaInfo['id_via'],
                    'feature_name' => $viaInfo['nombre'],
                    'distancia_metros' => $viaInfo['distancia_metros'],
                    'relacion' => $viaInfo['relacion'],
                    'metadata_json' => [
                        'tipo' => $tipoIncidente->nombre,
                        'estado' => $viaInfo['estado'],
                    ],
                ]);
            } else {
                ReporteGeografico::create([
                    'reporte_id' => $reporte->id,
                    'layer_name' => config('geodata.layer_name', 'vias_rurales'),
                    'feature_id' => null,
                    'feature_name' => null,
                    'distancia_metros' => null,
                    'relacion' => 'sin_relacion',
                    'metadata_json' => null,
                ]);
            }

            $duplicados = $this->deduplicacionService->verificarDuplicados(
                (float) $data['latitud'],
                (float) $data['longitud'],
                (int) $data['tipo_reporte_id'],
                $reporte->id
            );

            if ($duplicados['tiene_coincidencias']) {
                $this->deduplicacionService->registrarSimilares(
                    $reporte->id,
                    $duplicados['coincidencias'],
                    $reporte
                );
            }

            if (!empty($data['media_ids'])) {
                ReporteMultimedia::whereIn('id', $data['media_ids'])
                    ->whereNull('reporte_id')
                    ->update(['reporte_id' => $reporte->id]);
            }

            $reporte->load(['tipoIncidente', 'reporteGeografico', 'multimedia', 'similares']);

            return [
                'reporte' => $reporte,
                'via_info' => $viaInfo,
                'duplicados' => $duplicados,
            ];
        });
    }

    public function generarCodigo(TipoIncidente $tipoIncidente): string
    {
        $anio = (int) date('Y');
        $sigla = $tipoIncidente->sigla;

        $consecutivo = DB::transaction(function () use ($anio, $sigla) {
            $registro = DB::table('consecutivos_reporte')
                ->where('anio', $anio)
                ->where('sigla', $sigla)
                ->lockForUpdate()
                ->first();

            if ($registro) {
                $nuevoConsecutivo = $registro->ultimo_consecutivo + 1;
                DB::table('consecutivos_reporte')
                    ->where('anio', $anio)
                    ->where('sigla', $sigla)
                    ->update(['ultimo_consecutivo' => $nuevoConsecutivo, 'updated_at' => now()]);
            } else {
                $nuevoConsecutivo = 1;
                DB::table('consecutivos_reporte')->insert([
                    'anio' => $anio,
                    'sigla' => $sigla,
                    'ultimo_consecutivo' => $nuevoConsecutivo,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $nuevoConsecutivo;
        });

        return sprintf('%d-%s-%06d', $anio, $sigla, $consecutivo);
    }
}
