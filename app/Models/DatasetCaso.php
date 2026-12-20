<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatasetCaso extends Model
{
    protected $table = 'dataset_caso';

    protected $primaryKey = 'id_dataset_caso';

    public $timestamps = false;

    protected $fillable = [
        'id_experimento',
        'codigo_caso',
        'id_oferta_laboral',
        'id_postulante',
        'id_curriculum',
        'relevancia_esperada',
        'etiqueta_escenario',
        'es_control_sesgo',
        'grupo_control',
        'justificacion_experta',
    ];

    protected function casts(): array
    {
        return [
            'relevancia_esperada' => 'integer',
            'es_control_sesgo' => 'boolean',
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

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'id_curriculum', 'id_curriculum');
    }

    public function ejecuciones(): HasMany
    {
        return $this->hasMany(ExperimentoEjecucion::class, 'id_dataset_caso', 'id_dataset_caso');
    }
}
