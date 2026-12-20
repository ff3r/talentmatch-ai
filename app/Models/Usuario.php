<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_rol',
        'email',
        'password_hash',
        'nombre_completo',
        'nombres',
        'apellidos',
        'telefono',
        'estado',
        'token_activacion',
        'token_expira_at',
    ];

    protected $hidden = [
        'password_hash',
        'token_activacion',
    ];

    protected function casts(): array
    {
        return [
            'token_expira_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    // usa password_hash para mantener compatibilidad exacta con el esquema v2
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function empresa(): HasOne
    {
        return $this->hasOne(Empresa::class, 'id_usuario', 'id_usuario');
    }

    public function reclutador(): HasOne
    {
        return $this->hasOne(Reclutador::class, 'id_usuario', 'id_usuario');
    }

    public function postulante(): HasOne
    {
        return $this->hasOne(Postulante::class, 'id_usuario', 'id_usuario');
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(AuditoriaEvento::class, 'id_usuario_actor', 'id_usuario');
    }

    public function experimentosCreados(): HasMany
    {
        return $this->hasMany(Experimento::class, 'id_usuario_creador', 'id_usuario');
    }
}
