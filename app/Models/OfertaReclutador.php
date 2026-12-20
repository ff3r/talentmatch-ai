<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaReclutador extends Model
{
    protected $table = 'oferta_reclutador';

    protected $primaryKey = 'id_oferta_laboral';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_oferta_laboral',
        'id_reclutador',
        'id_empresa',
        'fecha_asignacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_asignacion' => 'datetime',
        ];
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }

    public function reclutador(): BelongsTo
    {
        return $this->belongsTo(Reclutador::class, 'id_reclutador', 'id_reclutador');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }
}
