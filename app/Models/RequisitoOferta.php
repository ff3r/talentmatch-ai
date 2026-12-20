<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequisitoOferta extends Model
{
    protected $table = 'requisito_oferta';

    protected $primaryKey = 'id_requisito_oferta';

    public $timestamps = false;

    protected $fillable = [
        'id_oferta_laboral',
        'id_catalogo_item',
        'nivel_requerido',
        'obligatorio',
    ];

    protected function casts(): array
    {
        return [
            'obligatorio' => 'boolean',
        ];
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }

    public function catalogoItem(): BelongsTo
    {
        return $this->belongsTo(CatalogoItem::class, 'id_catalogo_item', 'id_catalogo_item');
    }
}
