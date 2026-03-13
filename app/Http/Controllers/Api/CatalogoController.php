<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TipoIncidenteResource;
use App\Models\TipoIncidente;
use Illuminate\Http\JsonResponse;

class CatalogoController extends Controller
{
    public function tiposIncidente(): JsonResponse
    {
        $tipos = TipoIncidente::where('activo', true)->orderBy('nombre')->get();

        return response()->json([
            'success' => true,
            'message' => 'Catálogo de tipos de incidente',
            'data' => TipoIncidenteResource::collection($tipos),
            'errors' => null,
        ]);
    }
}
