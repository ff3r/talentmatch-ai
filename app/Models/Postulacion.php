<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Postulacion extends Model
{
    protected $table = 'postulacion';

    protected $primaryKey = 'id_postulacion';

    public $timestamps = false;

    protected $fillable = [
        'id_oferta_laboral',
        'id_postulante',
        'id_curriculum',
        'codigo_postulacion',
        'fecha_postulacion',
        'estado',
        'pretension_salarial',
        'moneda_pretension',
        'disponibilidad',
        'mensaje',
    ];

    protected function casts(): array
    {
        return [
            'fecha_postulacion' => 'datetime',
            'pretension_salarial' => 'decimal:2',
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

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'id_curriculum', 'id_curriculum');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialPostulacion::class, 'id_postulacion', 'id_postulacion');
    }

    public function entrevistas(): HasMany
    {
        return $this->hasMany(Entrevista::class, 'id_postulacion', 'id_postulacion');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeSeleccion::class, 'id_postulacion', 'id_postulacion');
    }
}
