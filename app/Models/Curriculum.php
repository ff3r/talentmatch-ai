<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curriculum extends Model
{
    protected $table = 'curriculum';

    protected $primaryKey = 'id_curriculum';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'nombre_archivo',
        'ruta_archivo',
        'tipo_mime',
        'tamano_bytes',
        'fecha_carga',
        'es_actual',
        'texto_extraido',
        'estado_extraccion',
        'extraccion_error',
        'fecha_extraccion',
    ];

    protected function casts(): array
    {
        return [
            'tamano_bytes' => 'integer',
            'es_actual' => 'boolean',
            'fecha_carga' => 'datetime',
            'fecha_extraccion' => 'datetime',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'id_curriculum', 'id_curriculum');
    }
}
