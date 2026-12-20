<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExperimentoMetrica extends Model
{
    protected $table = 'experimento_metrica';

    protected $primaryKey = 'id_metrica';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_experimento',
        'enfoque',
        'id_oferta_laboral',
        'total_casos',
        'total_relevantes',
        'precision_at_3',
        'precision_at_5',
        'recall_at_5',
        'ndcg_at_5',
        'mrr',
        'spearman_rho',
        'kendall_tau',
        'accuracy_binaria',
        'f1_score',
        'latencia_media_ms',
        'latencia_p95_ms',
        'tokens_totales',
        'costo_total_usd',
        'tasa_fallback',
        'diferencia_media_sesgo',
    ];

    protected function casts(): array
    {
        return [
            'total_casos' => 'integer',
            'total_relevantes' => 'integer',
            'precision_at_3' => 'decimal:4',
            'precision_at_5' => 'decimal:4',
            'recall_at_5' => 'decimal:4',
            'ndcg_at_5' => 'decimal:4',
            'mrr' => 'decimal:4',
            'spearman_rho' => 'decimal:4',
            'kendall_tau' => 'decimal:4',
            'accuracy_binaria' => 'decimal:4',
            'f1_score' => 'decimal:4',
            'latencia_media_ms' => 'decimal:2',
            'latencia_p95_ms' => 'decimal:2',
            'tokens_totales' => 'integer',
            'costo_total_usd' => 'decimal:6',
            'tasa_fallback' => 'decimal:4',
            'diferencia_media_sesgo' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function experimento(): BelongsTo
    {
        return $this->belongsTo(Experimento::class, 'id_experimento', 'id_experimento');
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }
}
