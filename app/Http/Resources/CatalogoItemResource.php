<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogoItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_catalogo_item' => $this->id_catalogo_item,
            'categoria' => $this->categoria,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
        ];
    }
}
