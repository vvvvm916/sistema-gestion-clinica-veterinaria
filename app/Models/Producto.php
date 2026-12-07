<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Producto extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'categoria',
        'cantidad_stock',
        'stock_minimo',
        'fecha_vencimiento',
    ];

    protected $casts = [
        'cantidad_stock' => 'integer',
        'stock_minimo' => 'integer',
        'fecha_vencimiento' => 'date',
    ];

    public function historiasClinicas(): BelongsToMany
    {
        return $this->belongsToMany(HistoriaClinica::class)->withPivot('cantidad')->withTimestamps();
    }
}
