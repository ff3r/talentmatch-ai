<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $table = 'empresa';

    protected $primaryKey = 'id_empresa';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_usuario',
        'ruc',
        'razon_social',
        'sector_industrial',
        'ubicacion_sede',
        'sitio_web',
        'estado_verificacion',
        'suspendida',
        'observacion_verificacion',
        'fecha_verificacion',
        'id_usuario_verificador',
    ];

    protected function casts(): array
    {
        return [
            'suspendida' => 'boolean',
            'fecha_verificacion' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function verificador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_verificador', 'id_usuario');
    }

    public function reclutadores(): HasMany
    {
        return $this->hasMany(Reclutador::class, 'id_empresa', 'id_empresa');
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaLaboral::class, 'id_empresa', 'id_empresa');
    }
}
