<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reporte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Endpoints públicos del Portal Vial Ciudadano.
 * Solo lectura — no expone datos personales (cédula, teléfono, nombre).
 */
class PortalController extends Controller
{
    // ------------------------------------------------------------------
    // GeoJSON de capas
    // ------------------------------------------------------------------

    /**
     * GET /api/portal/vias/intervenciones
     * GeoJSON de los segmentos de la red rural con intervención activa (p.ej. pavimentación).
     * Se obtiene uniendo proyectos_intervenciones con vias_rurales vía ILIKE sobre el nombre.
     * Cacheado 1 hora; se invalida con /cache-clear.
     */
    public function intervencionesGeoJson(): Response
    {
        $cacheKey = 'portal.geojson.intervenciones.v1';

        $cached = Cache::get($cacheKey);
        if ($cached && str_contains($cached, '"type"')) {
            return response($cached, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'public, max-age=3600');
        }

        $schema    = config('geodata.schema', 'public');
        $table     = config('geodata.table', 'vias_rurales');
        $geomCol   = config('geodata.geom_column', 'geom');
        $idCol     = config('geodata.id_column', 'id_via');
        $nombreCol = config('geodata.nombre_column', 'nombre');
        $estadoCol = config('geodata.estado_column', 'estado');
        $qualified = "\"{$schema}\".\"{$table}\"";

        try {
            $row = DB::selectOne("
                SELECT json_build_object(
                    'type',     'FeatureCollection',
                    'features', COALESCE(json_agg(f), '[]'::json)
                ) AS geojson
                FROM (
                    SELECT DISTINCT ON (v.{$idCol})
                        json_build_object(
                            'type',     'Feature',
                            'geometry', public.ST_AsGeoJSON(public.ST_Transform(v.{$geomCol}, 4326))::json,
                            'properties', json_build_object(
                                'id',               v.{$idCol},
                                'nombre_via',       COALESCE(v.{$nombreCol}, ''),
                                'proyecto',         p.nombre,
                                'tipo_intervencion',p.tipo_intervencion,
                                'km_tramo',         p.km_tramo,
                                'km_intervencion',  p.km_intervencion,
                                'anio',             p.anio,
                                'estado_via',       UPPER(TRIM(COALESCE(v.{$estadoCol}, ''))),
                                'capa',             'intervencion'
                            )
                        ) AS f
                    FROM proyectos_intervenciones p
                    JOIN {$qualified} v
                        ON v.{$geomCol} IS NOT NULL
                       AND p.nombre_via_clave IS NOT NULL
                       AND (
                           -- Caso normal: match por nombre del segmento
                           (p.nombre_via_destino IS NULL
                            AND LOWER(TRIM(COALESCE(v.{$nombreCol}, ''))) ILIKE '%' || LOWER(TRIM(p.nombre_via_clave)) || '%')
                           OR
                           -- Caso S/D: requiere origen Y destino ambos coincidan
                           (p.nombre_via_destino IS NOT NULL
                            AND LOWER(TRIM(COALESCE(v.origen, '')))  ILIKE '%' || LOWER(TRIM(p.nombre_via_clave))    || '%'
                            AND LOWER(TRIM(COALESCE(v.destino, ''))) ILIKE '%' || LOWER(TRIM(p.nombre_via_destino)) || '%')
                       )
                    WHERE p.activo = true
                    ORDER BY v.{$idCol}, p.id
                ) sub
            ");

            $json = $row->geojson;

            Cache::put($cacheKey, $json, 3600);

            return response($json, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'public, max-age=3600');
        } catch (\Exception $e) {
            Log::error('PortalController: error GeoJSON intervenciones', ['error' => $e->getMessage()]);
            return response('{"type":"FeatureCollection","features":[]}', 200)
                ->header('Content-Type', 'application/json');
        }
    }

    /**
     * GET /api/portal/vias/rurales
     * GeoJSON de la red vial rural administrada por el HGPT.
     * Usa los nombres de columna reales del config (geodata.php).
     */
    public function viasRuralesGeoJson(): Response
    {
        $cacheKey = 'portal.geojson.rurales.v5';

        $cached = Cache::get($cacheKey);
        if ($cached && str_contains($cached, '"Feature"')) {
            return response($cached, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'public, max-age=3600');
        }

        $schema    = config('geodata.schema', 'public');
        $table     = config('geodata.table', 'vias_tungurahua');
        $geomCol   = config('geodata.geom_column', 'geom');
        $idCol     = config('geodata.id_column', 'id_0');
        $nombreCol = config('geodata.nombre_column', 'tramo');
        $estadoCol = config('geodata.estado_column', 'estado_sup');
        $qualified = "\"{$schema}\".\"{$table}\"";

        try {
            $row = DB::selectOne("
                SELECT json_build_object(
                    'type', 'FeatureCollection',
                    'features', COALESCE(json_agg(f), '[]'::json)
                ) AS geojson
                FROM (
                    SELECT json_build_object(
                        'type',     'Feature',
                        'geometry', public.ST_AsGeoJSON(public.ST_Transform({$geomCol}, 4326))::json,
                        'properties', json_build_object(
                            'id',          {$idCol},
                            'nombre',      COALESCE({$nombreCol}, ''),
                            'estado',      UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO'))),
                            'origen',      COALESCE(origen, ''),
                            'destino',     COALESCE(destino, ''),
                            'proceso',     COALESCE(proceso, ''),
                            'canton',      COALESCE(canton, ''),
                            'parroquia',   COALESCE(parroquia, ''),
                            'codigo',      COALESCE(codigo, ''),
                            'superficie',  COALESCE(superficie, ''),
                            'longitud_km', ROUND(CAST(COALESCE(longitud, 0) / 1000.0 AS numeric), 3),
                            'jurisdiccion','HGPT',
                            'capa',        'rural'
                        )
                    ) AS f
                    FROM {$qualified}
                    WHERE {$geomCol} IS NOT NULL
                ) sub
            ");

            $json = $row->geojson;

            if (str_contains($json, '"Feature"')) {
                Cache::put($cacheKey, $json, 3600);
            }

            return response($json, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'public, max-age=3600');
        } catch (\Exception $e) {
            Log::error('PortalController: error GeoJSON rurales', ['error' => $e->getMessage()]);
            return response('{"type":"FeatureCollection","features":[]}', 200)
                ->header('Content-Type', 'application/json');
        }
    }

    /**
     * GET /api/portal/vias/rurales/estados
     * Resumen de km y segmentos por estado de la red vial rural.
     */
    public function estadosRurales(): JsonResponse
    {
        $data = Cache::remember('portal.estados.rurales', 3600, function () {
            $schema    = config('geodata.schema', 'public');
            $table     = config('geodata.table', 'vias_tungurahua');
            $geomCol   = config('geodata.geom_column', 'geom');
            $estadoCol = config('geodata.estado_column', 'estado_sup');
            $qualified = "\"{$schema}\".\"{$table}\"";

            try {
                $rows = DB::select("
                    SELECT
                        UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO'))) AS estado,
                        COUNT(*) AS total_vias,
                        ROUND(
                            CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric),
                            1
                        ) AS km_total
                    FROM {$qualified}
                    WHERE {$geomCol} IS NOT NULL
                    GROUP BY UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO')))
                    ORDER BY km_total DESC
                ");

                $totalKm = array_sum(array_map(fn($r) => (float) $r->km_total, $rows));

                return [
                    'estados'  => array_map(fn($r) => [
                        'estado'     => $r->estado,
                        'total_vias' => (int) $r->total_vias,
                        'km_total'   => (float) $r->km_total,
                    ], $rows),
                    'total_km' => round($totalKm, 1),
                ];
            } catch (\Exception $e) {
                Log::error('PortalController: error estados rurales', ['error' => $e->getMessage()]);
                return ['estados' => [], 'total_km' => 0];
            }
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * GET /api/portal/vias/urbanas
     * GeoJSON de la red vial urbana (Municipio de Ambato).
     * Cacheado 1 hora.
     */
    public function viasUrbanasGeoJson(): Response
    {
        $cacheKey  = 'portal.geojson.urbanas.v3';
        $cached    = Cache::get($cacheKey);
        if ($cached && str_contains($cached, '"Feature"')) {
            return response($cached, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'public, max-age=3600');
        }

        $cfg       = config('geodata.urbano');
        $qualified = "\"{$cfg['schema']}\".\"{$cfg['table']}\"";
        $geomCol   = $cfg['geom_column'];

        try {
            $row  = DB::selectOne("
                SELECT json_build_object(
                    'type', 'FeatureCollection',
                    'features', COALESCE(json_agg(f), '[]'::json)
                ) AS geojson
                FROM (
                    SELECT json_build_object(
                        'type', 'Feature',
                        'geometry', public.ST_AsGeoJSON(public.ST_Transform({$geomCol}, 4326))::json,
                        'properties', json_build_object(
                            'id',           gid,
                            'nombre',       descripcio,
                            'detalle',      descrip_ii,
                            'jurisdiccion', 'Municipio de Ambato',
                            'capa',         'urbana'
                        )
                    ) AS f
                    FROM {$qualified}
                    WHERE {$geomCol} IS NOT NULL
                ) sub
            ");
            $json = $row->geojson;

            if (str_contains($json, '"Feature"')) {
                Cache::put($cacheKey, $json, 3600);
            }

            return response($json, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'public, max-age=3600');
        } catch (\Exception $e) {
            Log::error('PortalController: error GeoJSON urbanas', ['error' => $e->getMessage()]);
            return response('{"type":"FeatureCollection","features":[]}', 200)
                ->header('Content-Type', 'application/json');
        }
    }

    // ------------------------------------------------------------------
    // Reportes públicos (sin datos personales)
    // ------------------------------------------------------------------

    /**
     * GET /api/portal/reportes
     * Listado paginado de reportes.
     * Filtros: estado, tipo_reporte_id, desde, hasta, jurisdiccion, canton, parroquia.
     */
    public function reportes(Request $request): JsonResponse
    {
        $request->validate([
            'estado'          => 'nullable|string|in:pendiente,en_proceso,resuelto',
            'tipo_reporte_id' => 'nullable|integer|exists:tipos_incidente,id',
            'desde'           => 'nullable|date',
            'hasta'           => 'nullable|date|after_or_equal:desde',
            'jurisdiccion'    => 'nullable|string|in:HGPT,municipio',
            'canton'          => 'nullable|string|max:100',
            'parroquia'       => 'nullable|string|max:100',
            'per_page'        => 'nullable|integer|min:5|max:50',
        ]);

        $query = Reporte::with(['tipoIncidente', 'reporteGeografico', 'multimedia'])
            ->select([
                'id',
                'codigo',
                'tipo_reporte_id',
                'descripcion',
                'fecha_reporte',
                'latitud',
                'longitud',
                'estado',
                'canal'
            ])
            ->orderByDesc('fecha_reporte');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('tipo_reporte_id')) {
            $query->where('tipo_reporte_id', $request->tipo_reporte_id);
        }
        if ($request->filled('desde')) {
            $query->whereDate('fecha_reporte', '>=', $request->desde);
        }
        if ($request->filled('hasta')) {
            $query->whereDate('fecha_reporte', '<=', $request->hasta);
        }
        if ($request->filled('jurisdiccion')) {
            $ruralLayer = config('geodata.layer_name', 'vias_rurales');
            if ($request->jurisdiccion === 'HGPT') {
                $query->whereHas('reporteGeografico', fn($q) => $q->where('layer_name', $ruralLayer));
            } else {
                $query->whereHas('reporteGeografico', fn($q) => $q->where('layer_name', '!=', $ruralLayer));
            }
        }
        if ($request->filled('canton') && DB::getDriverName() === 'pgsql') {
            $canton = $request->canton;
            $query->whereNotNull('geom')
                ->whereRaw(
                    'public.ST_Within(geom, public.ST_Transform((SELECT public.ST_Union(geom) FROM "geo.tungurahua"."cantones" WHERE UPPER(TRIM(canton)) = UPPER(TRIM(?))), 4326))',
                    [$canton]
                );
        }
        if ($request->filled('parroquia') && DB::getDriverName() === 'pgsql') {
            $parroquia = $request->parroquia;
            $query->whereNotNull('geom')
                ->whereRaw(
                    'public.ST_Within(geom, public.ST_Transform((SELECT public.ST_Union(geom) FROM "geo.tungurahua"."parroquias" WHERE UPPER(TRIM(parroquia)) = UPPER(TRIM(?))), 4326))',
                    [$parroquia]
                );
        }

        $paginated = $query->paginate($request->integer('per_page', 20));

        $items = $paginated->getCollection()->map(fn($r) => $this->serializeReporte($r));

        return response()->json([
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/portal/reportes/{codigo}
     * Detalle de un reporte por su código.
     */
    public function reporte(string $codigo): JsonResponse
    {
        $r = Reporte::with(['tipoIncidente', 'reporteGeografico', 'multimedia'])
            ->select([
                'id',
                'codigo',
                'tipo_reporte_id',
                'descripcion',
                'fecha_reporte',
                'latitud',
                'longitud',
                'estado',
                'canal'
            ])
            ->where('codigo', $codigo)
            ->firstOrFail();

        $data              = $this->serializeReporte($r);
        $data['fotos']     = $r->multimedia
            ->map(fn($m) => asset('storage/' . $m->url))
            ->values();

        return response()->json(['success' => true, 'data' => $data]);
    }

    // ------------------------------------------------------------------
    // Estadísticas del dashboard
    // ------------------------------------------------------------------

    /**
     * GET /api/portal/stats
     * Métricas resumidas para el panel de estadísticas. Cacheadas 5 minutos.
     */
    public function stats(): JsonResponse
    {
        $data = Cache::remember('portal.stats', 300, function () {
            $porEstado = Reporte::groupBy('estado')
                ->selectRaw('estado, count(*) as total')
                ->pluck('total', 'estado');

            $porTipo = Reporte::join('tipos_incidente', 'reportes.tipo_reporte_id', '=', 'tipos_incidente.id')
                ->groupBy('tipos_incidente.id', 'tipos_incidente.nombre', 'tipos_incidente.sigla')
                ->selectRaw('tipos_incidente.nombre, tipos_incidente.sigla, count(*) as total')
                ->orderByRaw('count(*) desc')
                ->limit(6)
                ->get()
                ->map(fn($r) => ['nombre' => $r->nombre, 'sigla' => $r->sigla, 'total' => (int) $r->total]);

            return [
                'total'         => Reporte::count(),
                'por_estado'    => $porEstado,
                'por_tipo'      => $porTipo,
                'ultima_semana' => Reporte::where('fecha_reporte', '>=', now()->subDays(7))->count(),
                'ultimo_mes'    => Reporte::where('fecha_reporte', '>=', now()->subDays(30))->count(),
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    // ------------------------------------------------------------------
    // Capas territoriales — límite, cantones y parroquias
    // ------------------------------------------------------------------

    /**
     * GET /api/portal/territorio/limite
     * GeoJSON del límite provincial de Tungurahua.
     */
    /**
     * POST /api/portal/cache-clear
     * Fuerza la regeneración de todos los GeoJSON cacheados del portal.
     */
    public function clearPortalCache(): JsonResponse
    {
        $keys = [
            'portal.geojson.rurales.v5',
            'portal.geojson.cantones.v5',
            'portal.geojson.parroquias.v5',
            'portal.geojson.limite.v2',
            'portal.geojson.urbanas.v3',
            'portal.geojson.intervenciones.v1',
            'portal.estados.rurales',
            'portal.stats',
            'portal.stats.canton',
            'portal.dashboard.red_vial',
            'portal.dashboard.reportes',
            'portal.dashboard.intervenciones',
        ];
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        Log::info('Portal: caché limpiado manualmente');
        return response()->json(['success' => true, 'message' => 'Caché limpiado. Las capas se recalcularán en la próxima solicitud.']);
    }

    public function limiteProvincialGeoJson(): Response
    {
        $json = Cache::remember('portal.geojson.limite.v2', 86400, function () {
            try {
                $row = DB::selectOne("
                    SELECT json_build_object(
                        'type', 'FeatureCollection',
                        'features', COALESCE(json_agg(f), '[]'::json)
                    ) AS geojson
                    FROM (
                        SELECT json_build_object(
                            'type',     'Feature',
                            'geometry', public.ST_AsGeoJSON(public.ST_Transform(geom, 4326))::json,
                            'properties', json_build_object(
                                'id',        id,
                                'provincia', COALESCE(provincia, ''),
                                'capa',      'limite_provincial'
                            )
                        ) AS f
                        FROM \"geo.tungurahua\".\"limite_provincial\"
                        WHERE geom IS NOT NULL
                    ) sub
                ");
                return $row->geojson;
            } catch (\Exception $e) {
                Log::error('PortalController: error GeoJSON limite', ['error' => $e->getMessage()]);
                return '{"type":"FeatureCollection","features":[]}';
            }
        });

        return response($json, 200)->header('Content-Type', 'application/json')
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /**
     * GET /api/portal/territorio/cantones
     * GeoJSON de los 9 cantones con km de vías rurales por cantón.
     */
    public function cantonesGeoJson(): Response
    {
        $json = Cache::remember('portal.geojson.cantones.v5', 3600, function () {
            $schema    = config('geodata.schema', 'public');
            $table     = config('geodata.table', 'vias_tungurahua');
            $geomCol   = config('geodata.geom_column', 'geom');
            $estadoCol = config('geodata.estado_column', 'estado_sup');
            $viasQ     = "\"{$schema}\".\"{$table}\"";

            try {
                // km de vías por cantón usando intersección espacial
                $row = DB::selectOne("
                    SELECT json_build_object(
                        'type', 'FeatureCollection',
                        'features', COALESCE(json_agg(f), '[]'::json)
                    ) AS geojson
                    FROM (
                        SELECT json_build_object(
                            'type',     'Feature',
                            'geometry', public.ST_AsGeoJSON(
                                            public.ST_SimplifyPreserveTopology(
                                                public.ST_Transform(c.geom, 4326), 0.002
                                            ), 5
                                        )::json,
                            'properties', json_build_object(
                                'id',        c.id,
                                'canton',    COALESCE(c.canton, ''),
                                'cod_canton',c.cod_canton,
                                'area_km2',  ROUND(CAST(c.area_cant AS numeric), 2),
                                'km_vias',   COALESCE(v.km_vias, 0),
                                'total_vias',COALESCE(v.total_vias, 0),
                                'capa',      'canton'
                            )
                        ) AS f
                        FROM \"geo.tungurahua\".\"cantones\" c
                        LEFT JOIN (
                            SELECT
                                canton,
                                COUNT(*) AS total_vias,
                                ROUND(CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric), 1) AS km_vias
                            FROM {$viasQ}
                            WHERE {$geomCol} IS NOT NULL
                            GROUP BY canton
                        ) v ON UPPER(TRIM(c.canton)) = UPPER(TRIM(v.canton))
                        WHERE c.geom IS NOT NULL
                    ) sub
                ");
                return $row->geojson;
            } catch (\Exception $e) {
                Log::error('PortalController: error GeoJSON cantones', ['error' => $e->getMessage()]);
                return '{"type":"FeatureCollection","features":[]}';
            }
        });

        return response($json, 200)->header('Content-Type', 'application/json')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * GET /api/portal/territorio/parroquias
     * GeoJSON de las 53 parroquias con km de vías rurales por parroquia.
     */
    public function parroquiasGeoJson(): Response
    {
        $json = Cache::remember('portal.geojson.parroquias.v5', 3600, function () {
            $schema    = config('geodata.schema', 'public');
            $table     = config('geodata.table', 'vias_tungurahua');
            $geomCol   = config('geodata.geom_column', 'geom');
            $viasQ     = "\"${schema}\".\"${table}\"";

            try {
                $row = DB::selectOne("
                    SELECT json_build_object(
                        'type', 'FeatureCollection',
                        'features', COALESCE(json_agg(f), '[]'::json)
                    ) AS geojson
                    FROM (
                        SELECT json_build_object(
                            'type',     'Feature',
                            'geometry', public.ST_AsGeoJSON(
                                            public.ST_SimplifyPreserveTopology(
                                                public.ST_Transform(p.geom, 4326), 0.001
                                            ), 5
                                        )::json,
                            'properties', json_build_object(
                                'id',          p.id,
                                'parroquia',   COALESCE(p.parroquia, ''),
                                'canton',      COALESCE(p.canton, ''),
                                'cod_parroq',  p.cod_parroq,
                                'cod_canton',  p.cod_canton,
                                'km_vias',     COALESCE(v.km_vias, 0),
                                'total_vias',  COALESCE(v.total_vias, 0),
                                'capa',        'parroquia'
                            )
                        ) AS f
                        FROM \"geo.tungurahua\".\"parroquias\" p
                        LEFT JOIN (
                            SELECT
                                parroquia,
                                COUNT(*) AS total_vias,
                                ROUND(CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric), 1) AS km_vias
                            FROM {$viasQ}
                            WHERE {$geomCol} IS NOT NULL
                            GROUP BY parroquia
                        ) v ON UPPER(TRIM(p.parroquia)) = UPPER(TRIM(v.parroquia))
                        WHERE p.geom IS NOT NULL
                    ) sub
                ");
                return $row->geojson;
            } catch (\Exception $e) {
                Log::error('PortalController: error GeoJSON parroquias', ['error' => $e->getMessage()]);
                return '{"type":"FeatureCollection","features":[]}';
            }
        });

        return response($json, 200)->header('Content-Type', 'application/json')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * GET /api/portal/territorio/stats-canton
     * Resumen de km de vías rurales agrupado por cantón + estado.
     */
    public function statsCanton(): JsonResponse
    {
        $data = Cache::remember('portal.stats.canton', 3600, function () {
            $schema    = config('geodata.schema', 'public');
            $table     = config('geodata.table', 'vias_tungurahua');
            $estadoCol = config('geodata.estado_column', 'estado_sup');
            $qualified = "\"{$schema}\".\"{$table}\"";

            try {
                $rows = DB::select("
                    SELECT
                        COALESCE(canton, 'Sin cantón')  AS canton,
                        UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO'))) AS estado,
                        COUNT(*) AS total_vias,
                        ROUND(CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric), 1) AS km_total
                    FROM {$qualified}
                    GROUP BY canton, UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO')))
                    ORDER BY canton, km_total DESC
                ");

                // Agrupar por cantón
                $cantones = [];
                foreach ($rows as $r) {
                    $c = $r->canton;
                    if (!isset($cantones[$c])) {
                        $cantones[$c] = ['canton' => $c, 'km_total' => 0, 'total_vias' => 0, 'por_estado' => []];
                    }
                    $cantones[$c]['km_total']   += (float) $r->km_total;
                    $cantones[$c]['total_vias'] += (int) $r->total_vias;
                    $cantones[$c]['por_estado'][] = [
                        'estado'     => $r->estado,
                        'km_total'   => (float) $r->km_total,
                        'total_vias' => (int) $r->total_vias,
                    ];
                }

                $result = array_values($cantones);
                usort($result, fn($a, $b) => $b['km_total'] <=> $a['km_total']);

                return [
                    'cantones'  => array_map(fn($c) => array_merge($c, ['km_total' => round($c['km_total'], 1)]), $result),
                    'total_km'  => round(array_sum(array_column($result, 'km_total')), 1),
                ];
            } catch (\Exception $e) {
                Log::error('PortalController: error stats cantón', ['error' => $e->getMessage()]);
                return ['cantones' => [], 'total_km' => 0];
            }
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    // ------------------------------------------------------------------
    // Catálogos del portal
    // ------------------------------------------------------------------

    /**
     * GET /api/portal/catalogos/territorios
     * Listado de cantones y parroquias para los selectores del filtro.
     */
    public function catalogoTerritorios(): JsonResponse
    {
        $data = Cache::remember('portal.catalogos.territorios.v1', 86400, function () {
            try {
                $cantones = DB::select(
                    'SELECT DISTINCT TRIM(canton) AS canton
                     FROM "geo.tungurahua"."cantones"
                     WHERE canton IS NOT NULL
                     ORDER BY canton'
                );
                $parroquias = DB::select(
                    'SELECT DISTINCT TRIM(parroquia) AS parroquia, TRIM(canton) AS canton
                     FROM "geo.tungurahua"."parroquias"
                     WHERE parroquia IS NOT NULL
                     ORDER BY canton, parroquia'
                );
                return [
                    'cantones'   => array_map(fn($r) => $r->canton, $cantones),
                    'parroquias' => array_map(fn($r) => [
                        'parroquia' => $r->parroquia,
                        'canton'    => $r->canton,
                    ], $parroquias),
                ];
            } catch (\Exception $e) {
                Log::error('PortalController: error catálogos territorios', ['error' => $e->getMessage()]);
                return ['cantones' => [], 'parroquias' => []];
            }
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    // ------------------------------------------------------------------
    // Dashboard ejecutivo
    // ------------------------------------------------------------------

    /**
     * GET /api/portal/dashboard
     * Datos consolidados para la vista "Resumen".
     * Red vial — cacheada 1 hora. Reportes — cacheados 5 minutos.
     */
    public function dashboard(): JsonResponse
    {
        $redVial        = Cache::remember('portal.dashboard.red_vial',        3600, fn() => $this->buildRedVialDashboard());
        $reportes       = Cache::remember('portal.dashboard.reportes',          300, fn() => $this->buildReportesDashboard());
        $intervenciones = Cache::remember('portal.dashboard.intervenciones',   3600, fn() => $this->buildIntervencionesDashboard());

        return response()->json([
            'success' => true,
            'data'    => compact('redVial', 'reportes', 'intervenciones'),
        ]);
    }

    private function buildIntervencionesDashboard(): array
    {
        try {
            $schema    = config('geodata.schema', 'public');
            $table     = config('geodata.table', 'vias_rurales');
            $geomCol   = config('geodata.geom_column', 'geom');
            $nombreCol = config('geodata.nombre_column', 'nombre');
            $qualified = "\"{$schema}\".\"{$table}\"";

            // Total de km de intervención (suma directa de la tabla de proyectos)
            $totals = \DB::selectOne("
                SELECT
                    COUNT(*)                         AS total_proyectos,
                    COALESCE(SUM(km_intervencion), 0) AS km_intervencion,
                    COALESCE(SUM(km_tramo), 0)        AS km_tramo
                FROM proyectos_intervenciones
                WHERE activo = true
            ");

            // Listado de proyectos con detección de si hay match en la capa
            $proyectos = \DB::select("
                SELECT
                    p.id,
                    p.nombre,
                    p.nombre_via_clave,
                    p.nombre_via_destino,
                    p.tipo_intervencion,
                    p.km_tramo,
                    p.km_intervencion,
                    p.anio,
                    EXISTS (
                        SELECT 1 FROM {$qualified} v
                        WHERE v.{$geomCol} IS NOT NULL
                          AND p.nombre_via_clave IS NOT NULL
                          AND (
                              (p.nombre_via_destino IS NULL
                               AND LOWER(TRIM(COALESCE(v.{$nombreCol},''))) ILIKE '%' || LOWER(TRIM(p.nombre_via_clave)) || '%')
                              OR
                              (p.nombre_via_destino IS NOT NULL
                               AND LOWER(TRIM(COALESCE(v.origen,'')))  ILIKE '%' || LOWER(TRIM(p.nombre_via_clave))    || '%'
                               AND LOWER(TRIM(COALESCE(v.destino,''))) ILIKE '%' || LOWER(TRIM(p.nombre_via_destino)) || '%')
                          )
                        LIMIT 1
                    ) AS tiene_match
                FROM proyectos_intervenciones p
                WHERE p.activo = true
                ORDER BY p.id
            ");

            return [
                'resumen' => [
                    'total_proyectos' => (int) $totals->total_proyectos,
                    'km_intervencion' => round((float) $totals->km_intervencion, 1),
                    'km_tramo'        => round((float) $totals->km_tramo, 1),
                ],
                'proyectos' => array_map(fn($p) => [
                    'id'               => $p->id,
                    'nombre'           => $p->nombre,
                    'tipo_intervencion' => $p->tipo_intervencion,
                    'km_tramo'         => (float) $p->km_tramo,
                    'km_intervencion'  => (float) $p->km_intervencion,
                    'anio'             => (int) $p->anio,
                    'tiene_match'      => (bool) $p->tiene_match,
                ], $proyectos),
            ];
        } catch (\Exception $e) {
            Log::error('dashboard: error intervenciones', ['error' => $e->getMessage()]);
            return ['resumen' => ['total_proyectos' => 0, 'km_intervencion' => 0, 'km_tramo' => 0], 'proyectos' => []];
        }
    }

    private function buildRedVialDashboard(): array
    {
        $schema    = config('geodata.schema', 'public');
        $table     = config('geodata.table', 'vias_tungurahua');
        $geomCol   = config('geodata.geom_column', 'geom');
        $estadoCol = config('geodata.estado_column', 'estado_sup');
        $qualified = "\"{$schema}\".\"{$table}\"";

        try {
            // ── General (por estado) ─────────────────────────
            $generalRows = DB::select("
                SELECT
                    UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO'))) AS estado,
                    COUNT(*) AS total_vias,
                    ROUND(CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric), 1) AS km_total
                FROM {$qualified}
                WHERE {$geomCol} IS NOT NULL
                GROUP BY UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO')))
                ORDER BY km_total DESC
            ");

            $totalKm      = array_sum(array_map(fn($r) => (float) $r->km_total, $generalRows));
            $totalSegmentos = array_sum(array_map(fn($r) => (int) $r->total_vias, $generalRows));

            $general = [
                'total_km'       => round($totalKm, 1),
                'total_segmentos' => $totalSegmentos,
                'estados'        => array_map(fn($r) => [
                    'estado'     => $r->estado,
                    'km_total'   => (float) $r->km_total,
                    'total_vias' => (int) $r->total_vias,
                ], $generalRows),
            ];

            // ── Por cantón ───────────────────────────────────
            $cantonRows = DB::select("
                SELECT
                    COALESCE(canton, 'Sin cantón') AS canton,
                    UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO'))) AS estado,
                    COUNT(*) AS total_vias,
                    ROUND(CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric), 1) AS km_total
                FROM {$qualified}
                WHERE {$geomCol} IS NOT NULL
                GROUP BY canton, UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO')))
                ORDER BY canton, km_total DESC
            ");

            $cantonesMap = [];
            foreach ($cantonRows as $r) {
                $c = $r->canton;
                if (!isset($cantonesMap[$c])) {
                    $cantonesMap[$c] = ['canton' => $c, 'km_total' => 0.0, 'total_vias' => 0, 'por_estado' => []];
                }
                $cantonesMap[$c]['km_total']   += (float) $r->km_total;
                $cantonesMap[$c]['total_vias'] += (int) $r->total_vias;
                $cantonesMap[$c]['por_estado'][] = [
                    'estado'     => $r->estado,
                    'km_total'   => (float) $r->km_total,
                    'total_vias' => (int) $r->total_vias,
                ];
            }
            $cantonesList = array_values($cantonesMap);
            usort($cantonesList, fn($a, $b) => $b['km_total'] <=> $a['km_total']);
            foreach ($cantonesList as &$c) {
                $c['km_total'] = round($c['km_total'], 1);
            }
            unset($c);

            // ── Por parroquia ────────────────────────────────
            $parroquiaRows = DB::select("
                SELECT
                    COALESCE(parroquia, 'Sin parroquia') AS parroquia,
                    COALESCE(canton, 'Sin cantón') AS canton,
                    UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO'))) AS estado,
                    COUNT(*) AS total_vias,
                    ROUND(CAST(SUM(COALESCE(longitud, 0)) / 1000.0 AS numeric), 1) AS km_total
                FROM {$qualified}
                WHERE {$geomCol} IS NOT NULL
                GROUP BY parroquia, canton, UPPER(TRIM(COALESCE({$estadoCol}, 'SIN ESTADO')))
                ORDER BY canton, parroquia, km_total DESC
            ");

            $parroqMap = [];
            foreach ($parroquiaRows as $r) {
                $key = $r->canton . '||' . $r->parroquia;
                if (!isset($parroqMap[$key])) {
                    $parroqMap[$key] = [
                        'parroquia'  => $r->parroquia,
                        'canton'     => $r->canton,
                        'km_total'   => 0.0,
                        'total_vias' => 0,
                        'por_estado' => [],
                    ];
                }
                $parroqMap[$key]['km_total']   += (float) $r->km_total;
                $parroqMap[$key]['total_vias'] += (int) $r->total_vias;
                $parroqMap[$key]['por_estado'][] = [
                    'estado'     => $r->estado,
                    'km_total'   => (float) $r->km_total,
                    'total_vias' => (int) $r->total_vias,
                ];
            }
            $parroquiasList = array_values($parroqMap);
            foreach ($parroquiasList as &$p) {
                $p['km_total'] = round($p['km_total'], 1);
            }
            unset($p);

            return compact('general', 'cantonesList', 'parroquiasList');
        } catch (\Exception $e) {
            Log::error('dashboard: error red vial', ['error' => $e->getMessage()]);
            return [
                'general'       => ['total_km' => 0, 'total_segmentos' => 0, 'estados' => []],
                'cantonesList'  => [],
                'parroquiasList' => [],
            ];
        }
    }

    private function buildReportesDashboard(): array
    {
        try {
            // Totales globales
            $porEstado = Reporte::groupBy('estado')
                ->selectRaw('estado, count(*) as total')
                ->pluck('total', 'estado');

            $porTipo = Reporte::join('tipos_incidente', 'reportes.tipo_reporte_id', '=', 'tipos_incidente.id')
                ->groupBy('tipos_incidente.id', 'tipos_incidente.nombre', 'tipos_incidente.sigla')
                ->selectRaw('tipos_incidente.nombre, tipos_incidente.sigla, count(*) as total')
                ->orderByRaw('count(*) desc')
                ->limit(6)
                ->get()
                ->map(fn($r) => ['nombre' => $r->nombre, 'sigla' => $r->sigla, 'total' => (int) $r->total]);

            $global = [
                'total'        => (int) Reporte::count(),
                'esta_semana'  => (int) Reporte::where('fecha_reporte', '>=', now()->subDays(7))->count(),
                'por_estado'   => [
                    'pendiente'  => (int) ($porEstado['pendiente']  ?? 0),
                    'en_proceso' => (int) ($porEstado['en_proceso'] ?? 0),
                    'resuelto'   => (int) ($porEstado['resuelto']   ?? 0),
                ],
                'por_tipo'     => $porTipo->values()->all(),
            ];

            // Por cantón — join espacial con la capa de cantones
            $porCanton = [];
            if (DB::getDriverName() === 'pgsql') {
                $cantonRows = DB::select("
                    SELECT
                        COALESCE(TRIM(c.canton), 'Sin cantón') AS canton,
                        COUNT(r.id)                             AS total,
                        COUNT(r.id) FILTER (WHERE r.estado = 'pendiente')  AS pendiente,
                        COUNT(r.id) FILTER (WHERE r.estado = 'en_proceso') AS en_proceso,
                        COUNT(r.id) FILTER (WHERE r.estado = 'resuelto')   AS resuelto
                    FROM \"geo.tungurahua\".\"cantones\" c
                    LEFT JOIN reportes r
                        ON r.geom IS NOT NULL
                        AND public.ST_Within(r.geom, public.ST_Transform(c.geom, 4326))
                    GROUP BY COALESCE(TRIM(c.canton), 'Sin cantón')
                    ORDER BY total DESC
                ");
                $porCanton = array_map(fn($r) => [
                    'canton'     => $r->canton,
                    'total'      => (int) $r->total,
                    'pendiente'  => (int) $r->pendiente,
                    'en_proceso' => (int) $r->en_proceso,
                    'resuelto'   => (int) $r->resuelto,
                ], $cantonRows);
            }

            return compact('global', 'porCanton');
        } catch (\Exception $e) {
            Log::error('dashboard: error reportes', ['error' => $e->getMessage()]);
            return [
                'global'    => ['total' => 0, 'esta_semana' => 0, 'por_estado' => ['pendiente' => 0, 'en_proceso' => 0, 'resuelto' => 0], 'por_tipo' => []],
                'porCanton' => [],
            ];
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function serializeReporte(Reporte $r): array
    {
        $geo          = $r->reporteGeografico;
        $jurisdiccion = $geo?->layer_name === 'vias_rurales' ? 'HGPT' : ($geo ? 'Municipio de Ambato' : null);
        $primeraFoto  = $r->multimedia->first();

        return [
            'codigo'        => $r->codigo,
            'tipo'          => $r->tipoIncidente?->nombre,
            'tipo_sigla'    => $r->tipoIncidente?->sigla,
            'descripcion'   => $r->descripcion,
            'fecha_reporte' => $r->fecha_reporte?->toIso8601String(),
            'latitud'       => $r->latitud ? (float) $r->latitud : null,
            'longitud'      => $r->longitud ? (float) $r->longitud : null,
            'estado'        => $r->estado,
            'canal'         => $r->canal,
            'via_nombre'    => $geo?->feature_name,
            'jurisdiccion'  => $jurisdiccion,
            'foto_url'      => $primeraFoto
                ? (str_starts_with($primeraFoto->url, '/')
                    ? asset(ltrim($primeraFoto->url, '/'))
                    : asset('storage/' . $primeraFoto->url))
                : null,
        ];
    }
}
