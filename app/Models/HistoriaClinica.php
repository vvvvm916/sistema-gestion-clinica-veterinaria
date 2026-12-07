<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HistoriaClinica extends Model
{
    use HasFactory;

    protected $table = 'historias_clinicas';

    protected $fillable = [
        'mascota_id',
        'veterinario_id',
        'cita_id',
        'tipo_atencion',
        'fecha',
        'motivo_consulta',
        'diagnostico',
        'tratamiento',
        'vacuna_nombre',
        'vacuna_aplicada_en',
        'vacuna_refuerzo_en',
    ];

    protected $casts = [
        'fecha' => 'date',
        'vacuna_aplicada_en' => 'date',
        'vacuna_refuerzo_en' => 'date',
    ];

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class);
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinario_id');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class);
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class)->withPivot('cantidad')->withTimestamps();
    }
}
