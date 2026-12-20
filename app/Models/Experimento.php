<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Experimento extends Model
{
    protected $table = 'experimento';

    protected $primaryKey = 'id_experimento';

    public const UPDATED_AT = null;

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'origen_datos',
        'criterios_etiquetado',
        'umbral_relevancia',
        'k_valores',
        'parametros_json',
        'id_usuario_creador',
        'estado',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected function casts(): array
    {
        return [
            'umbral_relevancia' => 'integer',
            'parametros_json' => 'array',
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_creador', 'id_usuario');
    }

    public function casos(): HasMany
    {
        return $this->hasMany(DatasetCaso::class, 'id_experimento', 'id_experimento');
    }

    public function ejecuciones(): HasMany
    {
        return $this->hasMany(ExperimentoEjecucion::class, 'id_experimento', 'id_experimento');
    }

    public function metricas(): HasMany
    {
        return $this->hasMany(ExperimentoMetrica::class, 'id_experimento', 'id_experimento');
    }
}
