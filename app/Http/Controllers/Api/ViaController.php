<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MatchRoadRequest;
use App\Services\GeoespacialUrbanoService;
use App\Services\MatchCombinadoService;
use Illuminate\Http\JsonResponse;

/**
 * Endpoints para la capa urbana (vias_ambato) y el match combinado rural+urbano.
 * No modifica ni reemplaza ninguna funcionalidad de IncidenteController.
 */
class ViaController extends Controller
{
    public function __construct(
        protected GeoespacialUrbanoService $servicioUrbano,
        protected MatchCombinadoService $matchCombinado
    ) {}

    /**
     * POST /api/vias/match-urbano
     *
     * Devuelve la vía urbana más cercana al punto dado (solo capa vias_ambato).
     * Útil para debug o cuando se quiere saber la calle urbana sin el contexto rural.
     */
    public function matchUrbano(MatchRoadRequest $request): JsonResponse
    {
        $via = $this->servicioUrbano->encontrarViaMasCercana(
            (float) $request->latitud,
            (float) $request->longitud
        );

        if (!$via) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ninguna vía urbana cercana o la fuente geográfica no está disponible',
                'data'    => null,
                'errors'  => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Vía urbana más cercana encontrada',
            'data'    => $via,
            'errors'  => null,
        ]);
    }

    /**
     * POST /api/vias/match-smart
     *
     * Consulta ambas capas (rural y urbana) y devuelve:
     *   - via_rural:        resultado de vias_rurales
     *   - via_urbana:       resultado de vias_ambato
     *   - via_seleccionada: la vía recomendada según prioridad
     *   - criterio:         rural_prioritario | fallback_urbano | sin_via_cercana
     *   - jurisdiccion:     rural | urbano | sin_determinar
     *   - responsable:      HGPT | Municipio de Ambato | Sin determinar
     *   - dentro_cobertura_hgpt: bool
     *
     * Regla: rural tiene prioridad. Solo se usa vía urbana si el punto está
     * fuera del umbral rural configurable (GEODATA_UMBRAL_JURISDICCION_RURAL, default 200 m).
     */
    public function matchSmart(MatchRoadRequest $request): JsonResponse
    {
        $resultado = $this->matchCombinado->matchSmart(
            (float) $request->latitud,
            (float) $request->longitud
        );

        $tieneDatos = $resultado['via_seleccionada'] !== null;

        return response()->json([
            'success' => $tieneDatos,
            'message' => $tieneDatos
                ? 'Match de vía completado'
                : 'No se encontró ninguna vía cercana en ninguna capa',
            'data'    => $resultado,
            'errors'  => null,
        ], $tieneDatos ? 200 : 404);
    }

    /**
     * POST /api/vias/jurisdiccion
     *
     * Determina si el punto cae bajo la jurisdicción del HGPT (vías rurales)
     * o del Municipio de Ambato (vías urbanas).
     * No almacena ningún dato; es una consulta pura de apoyo para el flujo n8n.
     */
    public function jurisdiccion(MatchRoadRequest $request): JsonResponse
    {
        $resultado = $this->matchCombinado->verificarJurisdiccion(
            (float) $request->latitud,
            (float) $request->longitud
        );

        return response()->json([
            'success' => true,
            'message' => match ($resultado['jurisdiccion']) {
                'rural'          => 'El punto está en jurisdicción rural (HGPT)',
                'urbano'         => 'El punto está en jurisdicción urbana (Municipio de Ambato)',
                default          => 'No se pudo determinar la jurisdicción del punto',
            },
            'data'    => $resultado,
            'errors'  => null,
        ]);
    }
}
