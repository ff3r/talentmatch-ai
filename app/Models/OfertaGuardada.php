<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaGuardada extends Model
{
    protected $table = 'oferta_guardada';

    protected $primaryKey = 'id_oferta_laboral';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_oferta_laboral',
        'id_postulante',
        'fecha_guardado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_guardado' => 'datetime',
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
}
