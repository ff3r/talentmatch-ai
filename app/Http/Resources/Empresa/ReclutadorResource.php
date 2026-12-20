<?php

namespace App\Http\Resources\Empresa;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReclutadorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_reclutador' => (int) $this->id_reclutador,
            'id_empresa' => (int) $this->id_empresa,
            'numero_documento' => $this->numero_documento,
            'cargo_empresa' => $this->cargo_empresa,
            'area_departamento' => $this->area_departamento,
            'id_usuario' => (int) $this->id_usuario,
            'email' => $this->usuario?->email,
            'nombres' => $this->usuario?->nombres,
            'apellidos' => $this->usuario?->apellidos,
            'nombre_completo' => $this->usuario?->nombre_completo,
            'estado' => $this->usuario?->estado,
            'created_at' => $this->usuario?->created_at?->format('Y-m-d H:i:s'),
            'ofertas_activas' => (int) ($this->ofertas_activas_count ?? 0),
            'en_proceso' => (int) ($this->en_proceso_count ?? 0),
        ];
    }
}
