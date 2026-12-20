<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MensajeSeleccion extends Model
{
    protected $table = 'mensaje_seleccion';

    protected $primaryKey = 'id_mensaje';

    public $timestamps = false;

    protected $fillable = [
        'id_postulacion',
        'id_remitente',
        'id_destinatario',
        'asunto',
        'contenido',
        'estado',
        'fecha_creacion',
        'fecha_envio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_creacion' => 'datetime',
            'fecha_envio' => 'datetime',
        ];
    }

    public function postulacion(): BelongsTo
    {
        return $this->belongsTo(Postulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function remitente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_remitente', 'id_usuario');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_destinatario', 'id_usuario');
    }
}
