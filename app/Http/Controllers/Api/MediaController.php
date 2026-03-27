<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Models\ReporteMultimedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $reporteId = (int) $request->input('reporte_id');
        $tipoArchivo = $request->input('tipo_archivo', 'foto');
        $mimeType = $request->input('mime_type', 'image/jpeg');

        /**
         * 1) Archivo directo
         */
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $hash = hash_file('sha256', $foto->getRealPath());

            $extension = $foto->getClientOriginalExtension() ?: $this->extensionFromMime($foto->getMimeType());
            $path = $foto->storeAs(
                'reportes/fotos/' . now()->format('Y/m/d'),
                Str::uuid() . '.' . $extension,
                'public'
            );

            $url = Storage::url($path);

            $media = ReporteMultimedia::create([
                'reporte_id'   => $reporteId,
                'tipo_archivo' => $tipoArchivo,
                'url'          => $url,
                'hash'         => $hash,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Imagen subida exitosamente.',
                'data' => [
                    'id'           => $media->id,
                    'reporte_id'   => $reporteId,
                    'url'          => $url,
                    'hash'         => $hash,
                    'tipo_archivo' => $tipoArchivo,
                    'source'       => 'file',
                ],
                'errors' => null,
            ], 201);
        }

        /**
         * 2) Base64
         */
        if (filled($request->input('base64'))) {
            $base64 = trim((string) $request->input('base64'));

            // soporta data URI o base64 puro
            if (preg_match('/^data:(.*?);base64,(.*)$/', $base64, $matches)) {
                $mimeType = $matches[1] ?: $mimeType;
                $base64 = $matches[2];
            }

            $binary = base64_decode($base64, true);

            if ($binary === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'El contenido base64 no es válido.',
                    'data'    => null,
                    'errors'  => [
                        'base64' => ['No se pudo decodificar la imagen base64.'],
                    ],
                ], 422);
            }

            $hash = hash('sha256', $binary);
            $extension = $this->extensionFromMime($mimeType);

            $path = 'reportes/fotos/' . now()->format('Y/m/d') . '/' . Str::uuid() . '.' . $extension;
            Storage::disk('public')->put($path, $binary);

            $url = Storage::url($path);

            $media = ReporteMultimedia::create([
                'reporte_id'   => $reporteId,
                'tipo_archivo' => $tipoArchivo,
                'url'          => $url,
                'hash'         => $hash,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Imagen base64 guardada exitosamente.',
                'data' => [
                    'id'           => $media->id,
                    'reporte_id'   => $reporteId,
                    'url'          => $url,
                    'hash'         => $hash,
                    'tipo_archivo' => $tipoArchivo,
                    'mime_type'    => $mimeType,
                    'source'       => 'base64',
                ],
                'errors' => null,
            ], 201);
        }

        /**
         * 3) URL remota
         */
        if (filled($request->input('url'))) {
            $sourceUrl = (string) $request->input('url');

            $response = Http::timeout(30)->get($sourceUrl);

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo descargar la imagen desde la URL proporcionada.',
                    'data'    => null,
                    'errors'  => [
                        'url' => ['La imagen remota no pudo descargarse.'],
                    ],
                ], 422);
            }

            $contentType = $response->header('Content-Type') ?? $mimeType;

            if (! Str::startsWith($contentType, 'image/')) {
                return response()->json([
                    'success' => false,
                    'message' => 'El recurso remoto no es una imagen válida.',
                    'data'    => null,
                    'errors'  => [
                        'url' => ['La URL no corresponde a una imagen válida.'],
                    ],
                ], 422);
            }

            $binary = $response->body();
            $hash = hash('sha256', $binary);
            $extension = $this->extensionFromMime($contentType);

            $path = 'reportes/fotos/' . now()->format('Y/m/d') . '/' . Str::uuid() . '.' . $extension;
            Storage::disk('public')->put($path, $binary);

            $url = Storage::url($path);

            $media = ReporteMultimedia::create([
                'reporte_id'   => $reporteId,
                'tipo_archivo' => $tipoArchivo,
                'url'          => $url,
                'hash'         => $hash,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Imagen descargada y registrada exitosamente.',
                'data' => [
                    'id'           => $media->id,
                    'reporte_id'   => $reporteId,
                    'url'          => $url,
                    'hash'         => $hash,
                    'tipo_archivo' => $tipoArchivo,
                    'mime_type'    => $contentType,
                    'source'       => 'url',
                ],
                'errors' => null,
            ], 201);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se recibió ninguna fuente de imagen válida.',
            'data'    => null,
            'errors'  => [
                'foto' => ['Debe enviar una foto, una URL o un base64.'],
            ],
        ], 422);
    }

    private function extensionFromMime(?string $mimeType): string
    {
        return match ($mimeType) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };
    }
}
