<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coincidencia extends Model
{
    protected $table = 'coincidencia';

    protected $primaryKey = 'id_coincidencia';

    public $timestamps = false;

    protected $fillable = [
        'id_oferta_laboral',
        'id_postulante',
        'id_evaluacion_vigente',
        'requiere_recalculo',
    ];

    protected function casts(): array
    {
        return [
            'requiere_recalculo' => 'boolean',
        ];
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }

    public function evaluacionVigente(): BelongsTo
    {
        return $this->belongsTo(EvaluacionIa::class, 'id_evaluacion_vigente', 'id_evaluacion_ia');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(EvaluacionIa::class, 'id_coincidencia', 'id_coincidencia');
    }
}
