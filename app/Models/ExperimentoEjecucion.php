<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExperimentoEjecucion extends Model
{
    protected $table = 'experimento_ejecucion';

    protected $primaryKey = 'id_ejecucion';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_experimento',
        'id_dataset_caso',
        'enfoque',
        'modelo',
        'puntaje_obtenido',
        'clasificacion',
        'obligatorios_faltantes_json',
        'justificacion',
        'id_ia_traza',
        'latencia_ms',
        'tokens_entrada',
        'tokens_salida',
        'costo_estimado_usd',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'puntaje_obtenido' => 'decimal:2',
            'obligatorios_faltantes_json' => 'array',
            'latencia_ms' => 'integer',
            'tokens_entrada' => 'integer',
            'tokens_salida' => 'integer',
            'costo_estimado_usd' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }

    public function experimento(): BelongsTo
    {
        return $this->belongsTo(Experimento::class, 'id_experimento', 'id_experimento');
    }

    public function caso(): BelongsTo
    {
        return $this->belongsTo(DatasetCaso::class, 'id_dataset_caso', 'id_dataset_caso');
    }

    public function traza(): BelongsTo
    {
        return $this->belongsTo(IaTraza::class, 'id_ia_traza', 'id_ia_traza');
    }
}
