<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EvaluacionIa extends Model
{
    protected $table = 'evaluacion_ia';

    protected $primaryKey = 'id_evaluacion_ia';

    public $timestamps = false;

    protected $fillable = [
        'id_coincidencia',
        'puntaje_matching',
        'clasificacion',
        'justificacion_semantica',
        'modelo_ia_utilizado',
        'fecha_evaluacion',
    ];

    protected function casts(): array
    {
        return [
            'puntaje_matching' => 'decimal:2',
            'fecha_evaluacion' => 'datetime',
        ];
    }

    public function coincidencia(): BelongsTo
    {
        return $this->belongsTo(Coincidencia::class, 'id_coincidencia', 'id_coincidencia');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(EvaluacionDetalle::class, 'id_evaluacion_ia', 'id_evaluacion_ia');
    }

    public function traza(): HasOne
    {
        return $this->hasOne(IaTraza::class, 'id_evaluacion_ia', 'id_evaluacion_ia');
    }
}
