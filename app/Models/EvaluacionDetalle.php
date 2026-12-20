<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluacionDetalle extends Model
{
    protected $table = 'evaluacion_detalle';

    protected $primaryKey = 'id_evaluacion_detalle';

    public $timestamps = false;

    protected $fillable = [
        'id_evaluacion_ia',
        'criterio',
        'valor_oferta',
        'valor_postulante',
        'puntaje',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'puntaje' => 'decimal:2',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionIa::class, 'id_evaluacion_ia', 'id_evaluacion_ia');
    }
}
