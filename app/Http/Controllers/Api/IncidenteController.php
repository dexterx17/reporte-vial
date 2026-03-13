<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckDuplicatesRequest;
use App\Http\Requests\MatchRoadRequest;
use App\Http\Requests\StoreReporteRequest;
use App\Http\Resources\ReporteResource;
use App\Services\DeduplicacionService;
use App\Services\GeoespacialService;
use App\Services\ReporteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class IncidenteController extends Controller
{
    public function __construct(
        protected GeoespacialService $geoespacialService,
        protected DeduplicacionService $deduplicacionService,
        protected ReporteService $reporteService
    ) {}

    public function matchRoad(MatchRoadRequest $request): JsonResponse
    {
        $via = $this->geoespacialService->encontrarViaMasCercana(
            (float) $request->latitud,
            (float) $request->longitud
        );

        if (!$via) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ninguna vía cercana o la fuente geográfica no está disponible',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Vía más cercana encontrada',
            'data' => $via,
            'errors' => null,
        ]);
    }

    public function checkDuplicates(CheckDuplicatesRequest $request): JsonResponse
    {
        $resultado = $this->deduplicacionService->verificarDuplicados(
            (float) $request->latitud,
            (float) $request->longitud,
            (int) $request->tipo_reporte_id
        );

        return response()->json([
            'success' => true,
            'message' => $resultado['tiene_coincidencias']
                ? 'Se encontraron reportes similares'
                : 'No se encontraron reportes similares',
            'data' => $resultado,
            'errors' => null,
        ]);
    }

    public function store(StoreReporteRequest $request): JsonResponse
    {
        try {
            $resultado = $this->reporteService->crearReporte($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Reporte creado exitosamente',
                'data' => [
                    'reporte' => new ReporteResource($resultado['reporte']),
                    'via_info' => $resultado['via_info'],
                    'duplicados' => $resultado['duplicados'],
                ],
                'errors' => null,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creando reporte', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Error al crear el reporte',
                'data' => null,
                'errors' => ['general' => $e->getMessage()],
            ], 500);
        }
    }
}
