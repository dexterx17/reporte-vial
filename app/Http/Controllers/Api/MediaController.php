<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Models\ReporteMultimedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $reporteId = (int) $request->input('reporte_id');
        $foto = $request->file('foto');
        $hash = hash_file('sha256', $foto->getRealPath());

        $path = $foto->store('reportes/fotos', 'public');
        $url = Storage::url($path);

        $media = ReporteMultimedia::create([
            'reporte_id' => $reporteId,
            'tipo_archivo' => 'foto',
            'url' => $url,
            'hash' => $hash,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Imagen subida exitosamente',
            'data' => [
                'id' => $media->id,
                'url' => $url,
                'hash' => $hash,
                'tipo_archivo' => 'foto',
            ],
            'errors' => null,
        ], 201);
    }
}
