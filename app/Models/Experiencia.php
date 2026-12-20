<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experiencia extends Model
{
    protected $table = 'experiencia';

    protected $primaryKey = 'id_experiencia';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'empresa',
        'cargo',
        'fecha_inicio',
        'fecha_fin',
        'periodo_original',
        'modalidad_ubicacion',
        'funciones_desempenadas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }
}
