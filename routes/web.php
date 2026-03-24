<?php

use Illuminate\Support\Facades\Route;

// SPA shell — Vue Router maneja toda la navegación del lado del cliente.
// La ruta catch-all abarca todo lo que no sea /api/** (gestionado en api.php).
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '.*');
