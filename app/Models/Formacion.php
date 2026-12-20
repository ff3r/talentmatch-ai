<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Formacion extends Model
{
    protected $table = 'formacion';

    protected $primaryKey = 'id_formacion';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'institucion',
        'grado_obtenido',
        'id_nivel_formacion',
        'anio_inicio',
        'anio_egreso',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'anio_inicio' => 'integer',
            'anio_egreso' => 'integer',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }

    public function nivelFormacion(): BelongsTo
    {
        return $this->belongsTo(CatalogoItem::class, 'id_nivel_formacion', 'id_catalogo_item');
    }
}
