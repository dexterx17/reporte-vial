<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReporteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'canal' => $this->canal,
            'telefono' => $this->telefono,
            'cedula' => $this->cedula,
            'nombre' => $this->nombre,
            'tipo_incidente' => $this->whenLoaded('tipoIncidente', fn() => [
                'id' => $this->tipoIncidente->id,
                'codigo' => $this->tipoIncidente->codigo,
                'sigla' => $this->tipoIncidente->sigla,
                'nombre' => $this->tipoIncidente->nombre,
            ]),
            'descripcion' => $this->descripcion,
            'fecha_reporte' => $this->fecha_reporte,
            'latitud' => $this->latitud,
            'longitud' => $this->longitud,
            'precision_ubicacion' => $this->precision_ubicacion,
            'estado' => $this->estado,
            'revisado' => $this->revisado,
            'requiere_revision' => $this->requiere_revision,
            'reporte_geografico' => $this->whenLoaded('reporteGeografico', fn() => $this->reporteGeografico ? [
                'layer_name' => $this->reporteGeografico->layer_name,
                'feature_id' => $this->reporteGeografico->feature_id,
                'feature_name' => $this->reporteGeografico->feature_name,
                'distancia_metros' => $this->reporteGeografico->distancia_metros,
                'relacion' => $this->reporteGeografico->relacion,
            ] : null),
            'multimedia' => $this->whenLoaded('multimedia', fn() => $this->multimedia->map(fn($m) => [
                'id' => $m->id,
                'tipo_archivo' => $m->tipo_archivo,
                'url' => $m->url,
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
