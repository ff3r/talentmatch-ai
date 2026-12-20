<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParametroHistorial extends Model
{
    protected $table = 'parametro_historial';

    protected $primaryKey = 'id_parametro_historial';

    public $timestamps = false;

    protected $fillable = [
        'clave',
        'valor_anterior',
        'valor_nuevo',
        'motivo',
        'id_usuario_actor',
        'fecha_cambio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cambio' => 'datetime',
        ];
    }

    public function parametro(): BelongsTo
    {
        return $this->belongsTo(ParametroSistema::class, 'clave', 'clave');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_actor', 'id_usuario');
    }
}
