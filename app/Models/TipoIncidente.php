<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TipoIncidente extends Model
{
    use HasFactory;

    protected $table = 'tipos_incidente';

    protected $fillable = [
        'codigo',
        'sigla',
        'nombre',
        'descripcion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function reportes(): HasMany
    {
        return $this->hasMany(Reporte::class, 'tipo_reporte_id');
    }
}
