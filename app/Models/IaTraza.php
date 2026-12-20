<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IaTraza extends Model
{
    protected $table = 'ia_traza';

    protected $primaryKey = 'id_ia_traza';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_evaluacion_ia',
        'enfoque',
        'proveedor',
        'modelo',
        'hash_entrada',
        'prompt_resumen',
        'respuesta_cruda_json',
        'latencia_ms',
        'tokens_entrada',
        'tokens_salida',
        'costo_estimado_usd',
        'cache_hit',
        'estado',
        'error_detalle',
    ];

    protected function casts(): array
    {
        return [
            'latencia_ms' => 'integer',
            'tokens_entrada' => 'integer',
            'tokens_salida' => 'integer',
            'costo_estimado_usd' => 'decimal:6',
            'cache_hit' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionIa::class, 'id_evaluacion_ia', 'id_evaluacion_ia');
    }

    public function ejecucionesExperimento(): HasMany
    {
        return $this->hasMany(ExperimentoEjecucion::class, 'id_ia_traza', 'id_ia_traza');
    }
}
