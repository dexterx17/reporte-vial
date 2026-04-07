<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\IncidenteController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\ViaController;
use App\Http\Controllers\Api\PortalController;

// ---------------------------------------------------------------------------
// Portal Vial Ciudadano — endpoints públicos de solo lectura
// ---------------------------------------------------------------------------
Route::prefix('portal')->middleware('throttle:120,1')->group(function () {
    // Vías
    Route::get('/vias/rurales',            [PortalController::class, 'viasRuralesGeoJson']);
    Route::get('/vias/rurales/estados',    [PortalController::class, 'estadosRurales']);
    Route::get('/vias/urbanas',            [PortalController::class, 'viasUrbanasGeoJson']);
    Route::get('/vias/intervenciones',     [PortalController::class, 'intervencionesGeoJson']);
    // Territorio
    Route::get('/territorio/limite',       [PortalController::class, 'limiteProvincialGeoJson']);
    Route::get('/territorio/cantones',     [PortalController::class, 'cantonesGeoJson']);
    Route::get('/territorio/parroquias',   [PortalController::class, 'parroquiasGeoJson']);
    Route::get('/territorio/stats-canton', [PortalController::class, 'statsCanton']);
    // Reportes
    Route::get('/reportes',              [PortalController::class, 'reportes']);
    Route::get('/reportes/{codigo}',     [PortalController::class, 'reporte']);
    Route::get('/stats',                 [PortalController::class, 'stats']);
    Route::get('/catalogos/territorios', [PortalController::class, 'catalogoTerritorios']);
    Route::post('/cache-clear',          [PortalController::class, 'clearPortalCache']);
    // Dashboard ejecutivo
    Route::get('/dashboard',             [PortalController::class, 'dashboard']);
});

Route::prefix('incidentes')->group(function () {
    Route::post('/match-road', [IncidenteController::class, 'matchRoad']);
    Route::post('/check-duplicates', [IncidenteController::class, 'checkDuplicates']);
    Route::post('/', [IncidenteController::class, 'store']);
});

Route::post('/media', [MediaController::class, 'store']);

Route::prefix('catalogos')->group(function () {
    Route::get('/tipos-incidente', [CatalogoController::class, 'tiposIncidente']);
});

// ---------------------------------------------------------------------------
// Endpoints de capas geoespaciales (rural + urbana)
// No modifican ningún reporte; son consultas de apoyo para el flujo n8n.
// ---------------------------------------------------------------------------
Route::prefix('vias')->group(function () {
    // Vía urbana más cercana (solo capa vias_ambato)
    Route::post('/match-urbano', [ViaController::class, 'matchUrbano']);

    // Match inteligente: consulta rural y urbano, prioriza rural (HGPT)
    Route::post('/match-smart', [ViaController::class, 'matchSmart']);

    // Verifica jurisdicción del punto: HGPT (rural) o Municipio de Ambato (urbano)
    Route::post('/jurisdiccion', [ViaController::class, 'jurisdiccion']);
});
