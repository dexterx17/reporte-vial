<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsecutivoReporte extends Model
{
    protected $table = 'consecutivos_reporte';

    protected $fillable = [
        'anio',
        'sigla',
        'ultimo_consecutivo',
    ];
}
