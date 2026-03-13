<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\IncidenteController;
use App\Http\Controllers\Api\MediaController;

Route::prefix('incidentes')->group(function () {
    Route::post('/match-road', [IncidenteController::class, 'matchRoad']);
    Route::post('/check-duplicates', [IncidenteController::class, 'checkDuplicates']);
    Route::post('/', [IncidenteController::class, 'store']);
});

Route::post('/media', [MediaController::class, 'store']);

Route::prefix('catalogos')->group(function () {
    Route::get('/tipos-incidente', [CatalogoController::class, 'tiposIncidente']);
});
