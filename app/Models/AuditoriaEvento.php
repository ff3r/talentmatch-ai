<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaEvento extends Model
{
    protected $table = 'auditoria_evento';

    protected $primaryKey = 'id_evento';

    public const UPDATED_AT = null;

    protected $fillable = [
        'categoria',
        'accion',
        'id_usuario_actor',
        'actor_nombre',
        'entidad_objetivo',
        'detalle',
        'ip_origen',
        'resultado',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_actor', 'id_usuario');
    }
}
