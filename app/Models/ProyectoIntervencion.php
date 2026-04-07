<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProyectoIntervencion extends Model
{
    protected $table = 'proyectos_intervenciones';

    protected $fillable = [
        'nombre',
        'nombre_via_clave',
        'nombre_via_destino',
        'tipo_intervencion',
        'km_tramo',
        'km_intervencion',
        'anio',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'km_tramo'        => 'float',
            'km_intervencion' => 'float',
            'anio'            => 'integer',
            'activo'          => 'boolean',
        ];
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}
