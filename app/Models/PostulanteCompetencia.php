<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostulanteCompetencia extends Model
{
    protected $table = 'postulante_competencia';

    protected $primaryKey = 'id_postulante';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_postulante',
        'id_catalogo_item',
        'nivel',
    ];

    public function postulante(): BelongsTo
    {
        return $this->belongsTo(Postulante::class, 'id_postulante', 'id_postulante');
    }

    public function catalogoItem(): BelongsTo
    {
        return $this->belongsTo(CatalogoItem::class, 'id_catalogo_item', 'id_catalogo_item');
    }
}
