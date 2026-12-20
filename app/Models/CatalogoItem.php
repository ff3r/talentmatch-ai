<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogoItem extends Model
{
    protected $table = 'catalogo_item';

    protected $primaryKey = 'id_catalogo_item';

    public const UPDATED_AT = null;

    protected $fillable = [
        'categoria',
        'codigo',
        'nombre',
        'descripcion',
        'origen',
        'estado',
        'id_usuario_creador',
        'id_catalogo_destino',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_creador', 'id_usuario');
    }

    public function destino(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_catalogo_destino', 'id_catalogo_item');
    }

    public function fusionados(): HasMany
    {
        return $this->hasMany(self::class, 'id_catalogo_destino', 'id_catalogo_item');
    }
}
