<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReporteGeografico extends Model
{
    protected $table = 'reportes_geograficos';

    protected $fillable = [
        'reporte_id',
        'layer_name',
        'feature_id',
        'feature_name',
        'distancia_metros',
        'relacion',
        'metadata_json',
    ];

    protected $casts = [
        'metadata_json' => 'array',
        'distancia_metros' => 'decimal:2',
    ];

    public function reporte(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'reporte_id');
    }
}
