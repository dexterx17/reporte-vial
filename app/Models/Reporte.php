<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reporte extends Model
{
    protected $table = 'reportes';

    protected $fillable = [
        'codigo',
        'canal',
        'telefono',
        'cedula',
        'nombre',
        'tipo_reporte_id',
        'descripcion',
        'fecha_reporte',
        'latitud',
        'longitud',
        'geom',
        'precision_ubicacion',
        'estado',
        'fuente_mensaje',
        'hash_deduplicacion',
        'revisado',
        'requiere_revision',
    ];

    protected $casts = [
        'revisado' => 'boolean',
        'requiere_revision' => 'boolean',
        'latitud' => 'decimal:7',
        'longitud' => 'decimal:7',
        'fecha_reporte' => 'datetime',
    ];

    public function tipoIncidente(): BelongsTo
    {
        return $this->belongsTo(TipoIncidente::class, 'tipo_reporte_id');
    }

    public function reporteGeografico(): HasOne
    {
        return $this->hasOne(ReporteGeografico::class, 'reporte_id');
    }

    public function multimedia(): HasMany
    {
        return $this->hasMany(ReporteMultimedia::class, 'reporte_id');
    }

    public function similares(): HasMany
    {
        return $this->hasMany(ReporteSimilar::class, 'reporte_id');
    }
}
