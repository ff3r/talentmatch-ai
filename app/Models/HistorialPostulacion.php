<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialPostulacion extends Model
{
    protected $table = 'historial_postulacion';

    protected $primaryKey = 'id_historial';

    public $timestamps = false;

    protected $fillable = [
        'id_postulacion',
        'id_usuario_actor',
        'estado_anterior',
        'estado_nuevo',
        'nota',
        'visible_postulante',
        'fecha_evento',
    ];

    protected function casts(): array
    {
        return [
            'visible_postulante' => 'boolean',
            'fecha_evento' => 'datetime',
        ];
    }

    public function postulacion(): BelongsTo
    {
        return $this->belongsTo(Postulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_actor', 'id_usuario');
    }
}
