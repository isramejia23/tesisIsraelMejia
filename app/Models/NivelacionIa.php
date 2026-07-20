<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NivelacionIa extends Model
{
    protected $table = 'nivelaciones_ia';

    protected $fillable = [
        'generado_por',
        'estado',
        'metricas_antes',
        'metricas_despues',
        'sugerencias',
        'resumen_ia',
        'tareas_movidas',
    ];

    protected $casts = [
        'metricas_antes'   => 'array',
        'metricas_despues' => 'array',
        'sugerencias'      => 'array',
    ];

    public function generadoPor()
    {
        return $this->belongsTo(User::class, 'generado_por');
    }
}
