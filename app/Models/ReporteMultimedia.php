<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReporteMultimedia extends Model
{
    protected $table = 'reportes_multimedia';

    protected $fillable = [
        'reporte_id',
        'tipo_archivo',
        'url',
        'hash',
    ];

    public function reporte(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'reporte_id');
    }
}
