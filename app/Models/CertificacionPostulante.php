<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificacionPostulante extends Model
{
    protected $table = 'certificacion_postulante';

    protected $primaryKey = 'id_certificacion';

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'id_catalogo_item',
        'nombre',
        'emisor',
        'anio',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
        ];
    }

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }

    public function catalogoItem(): BelongsTo
    {
        return $this->belongsTo(CatalogoItem::class, 'id_catalogo_item', 'id_catalogo_item');
    }
}
