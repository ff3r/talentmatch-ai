<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CursoPostulante extends Model
{
    protected $table = 'curso_postulante';

    protected $primaryKey = 'id_curso';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'nombre',
        'institucion',
        'fecha_inicio',
        'fecha_fin',
        'descripcion',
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
