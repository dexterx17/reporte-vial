<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Reporte;
use App\Models\ReporteSimilar;

class DeduplicacionService
{
    protected float $distanciaMaxima = 100.0;
    protected float $distanciaDuplicadoFuerte = 50.0;
    protected int $horasRecientes = 24;

    public function verificarDuplicados(
        float $latitud,
        float $longitud,
        int $tipoReporteId,
        ?int $excluirReporteId = null
    ): array {
        $horas = $this->horasRecientes;
        $excludeClause = $excluirReporteId ? "AND r.id != {$excluirReporteId}" : "";

        $query = DB::select("
            SELECT
                r.id,
                r.codigo,
                r.nombre,
                r.descripcion,
                r.estado,
                r.fecha_reporte,
                ST_Distance(
                    r.geom::geography,
                    ST_SetSRID(ST_MakePoint(:longitud, :latitud), 4326)::geography
                ) as distancia_metros
            FROM reportes r
            WHERE r.tipo_reporte_id = :tipo_reporte_id
            AND r.created_at >= NOW() - INTERVAL '{$horas} hours'
            AND r.geom IS NOT NULL
            AND ST_Distance(
                r.geom::geography,
                ST_SetSRID(ST_MakePoint(:longitud2, :latitud2), 4326)::geography
            ) <= :distancia_maxima
            {$excludeClause}
            ORDER BY distancia_metros ASC
        ", [
            'latitud' => $latitud,
            'longitud' => $longitud,
            'tipo_reporte_id' => $tipoReporteId,
            'latitud2' => $latitud,
            'longitud2' => $longitud,
            'distancia_maxima' => $this->distanciaMaxima,
        ]);

        if (empty($query)) {
            return [
                'tiene_coincidencias' => false,
                'clasificacion_general' => 'nuevo',
                'coincidencias' => [],
            ];
        }

        $coincidencias = [];
        $clasificacionGeneral = 'nuevo';

        foreach ($query as $row) {
            $distancia = (float) $row->distancia_metros;
            $decision = $this->clasificarDuplicado($distancia);

            if ($decision === 'duplicado_fuerte') {
                $clasificacionGeneral = 'duplicado_fuerte';
            } elseif ($decision === 'relacionado' && $clasificacionGeneral !== 'duplicado_fuerte') {
                $clasificacionGeneral = 'relacionado';
            }

            $coincidencias[] = [
                'reporte_id' => $row->id,
                'codigo' => $row->codigo,
                'nombre' => $row->nombre,
                'descripcion' => $row->descripcion,
                'estado' => $row->estado,
                'fecha_reporte' => $row->fecha_reporte,
                'distancia_metros' => round($distancia, 2),
                'decision' => $decision,
            ];
        }

        return [
            'tiene_coincidencias' => !empty($coincidencias),
            'clasificacion_general' => $clasificacionGeneral,
            'coincidencias' => $coincidencias,
        ];
    }

    public function clasificarDuplicado(float $distanciaMetros): string
    {
        if ($distanciaMetros <= $this->distanciaDuplicadoFuerte) {
            return 'duplicado_fuerte';
        }
        return 'relacionado';
    }

    public function registrarSimilares(int $reporteId, array $coincidencias, Reporte $reporte): void
    {
        foreach ($coincidencias as $coincidencia) {
            $reporteRelacionado = Reporte::find($coincidencia['reporte_id']);
            if (!$reporteRelacionado) {
                continue;
            }

            $diferenciaTiempo = null;
            if ($reporteRelacionado->fecha_reporte) {
                $diferenciaTiempo = abs(
                    $reporte->fecha_reporte->diffInMinutes($reporteRelacionado->fecha_reporte)
                );
            }

            ReporteSimilar::create([
                'reporte_id' => $reporteId,
                'reporte_relacionado_id' => $coincidencia['reporte_id'],
                'distancia_metros' => $coincidencia['distancia_metros'],
                'diferencia_tiempo' => (int)$diferenciaTiempo,
                'score_similitud' => 0,
                'decision_final' => $coincidencia['decision'],
            ]);
        }
    }
}
