<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReporteSimilar extends Model
{
    protected $table = 'reportes_similares';

    protected $fillable = [
        'reporte_id',
        'reporte_relacionado_id',
        'distancia_metros',
        'diferencia_tiempo',
        'score_similitud',
        'decision_final',
    ];

    protected $casts = [
        'distancia_metros' => 'decimal:2',
        'score_similitud' => 'decimal:2',
    ];

    public function reporte(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'reporte_id');
    }

    public function reporteRelacionado(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'reporte_relacionado_id');
    }
}
