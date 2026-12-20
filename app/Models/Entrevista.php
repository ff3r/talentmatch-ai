<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entrevista extends Model
{
    protected $table = 'entrevista';

    protected $primaryKey = 'id_entrevista';

    public $timestamps = false;

    protected $fillable = [
        'id_postulacion',
        'id_reclutador',
        'fecha_hora',
        'enlace',
        'mensaje',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function postulacion(): BelongsTo
    {
        return $this->belongsTo(Postulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function reclutador(): BelongsTo
    {
        return $this->belongsTo(Reclutador::class, 'id_reclutador', 'id_reclutador');
    }
}
