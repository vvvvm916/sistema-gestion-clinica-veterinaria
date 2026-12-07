<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporteGeneracion extends Model
{
    protected $fillable = [
        'user_id',
        'generado_por',
        'correo_generador',
        'desde',
        'hasta',
        'created_at',
    ];

    protected $casts = [
        'desde' => 'date',
        'hasta' => 'date',
        'created_at' => 'datetime',
    ];
}
