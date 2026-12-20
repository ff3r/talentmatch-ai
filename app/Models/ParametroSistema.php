<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParametroSistema extends Model
{
    protected $table = 'parametro_sistema';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
        'updated_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public function historial(): HasMany
    {
        return $this->hasMany(ParametroHistorial::class, 'clave', 'clave');
    }
}
