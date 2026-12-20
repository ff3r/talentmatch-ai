<?php

namespace App\Http\Resources\Postulante;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurriculumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resolver = $this->additional['disponible'] ?? false;

        return [
            'id_curriculum' => (int) $this->id_curriculum,
            'nombre_archivo' => $this->nombre_archivo,
            'tamano_bytes' => (int) $this->tamano_bytes,
            'fecha_carga' => $this->fecha_carga?->format('Y-m-d H:i:s'),
            'es_actual' => (bool) $this->es_actual,
            'disponible' => (bool) $resolver,
            'estado_extraccion' => $this->estado_extraccion ?? 'pendiente',
            'extraccion_error' => $this->extraccion_error,
            'fecha_extraccion' => $this->fecha_extraccion?->format('Y-m-d H:i:s'),
            'tiene_texto_extraido' => trim((string) $this->texto_extraido) !== '',
        ];
    }
}
