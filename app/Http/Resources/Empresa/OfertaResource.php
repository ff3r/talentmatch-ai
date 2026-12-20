<?php

namespace App\Http\Resources\Empresa;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfertaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $detailed = (bool) ($this->additional['detailed'] ?? false);

        $data = [
            'id_oferta_laboral' => (int) $this->id_oferta_laboral,
            'codigo_oferta' => $this->codigo_oferta,
            'titulo_puesto' => $this->titulo_puesto,
            'id_area' => $this->id_area === null ? null : (int) $this->id_area,
            'area' => $this->area?->nombre,
            'id_nivel_formacion' => $this->id_nivel_formacion === null ? null : (int) $this->id_nivel_formacion,
            'formacion' => $this->nivelFormacion?->nombre,
            'descripcion' => $this->descripcion,
            'funciones' => $this->funciones,
            'modalidad' => $this->modalidad,
            'ubicacion' => $this->ubicacion,
            'anos_experiencia_minima' => $this->anos_experiencia_minima === null ? null : (int) $this->anos_experiencia_minima,
            'anos_experiencia_maxima' => $this->anos_experiencia_maxima === null ? null : (int) $this->anos_experiencia_maxima,
            'salario_minimo' => $this->salario_minimo,
            'salario_maximo' => $this->salario_maximo,
            'moneda_salario' => $this->moneda_salario,
            'salario_visible' => (int) $this->salario_visible,
            'beneficios' => $this->beneficios,
            'estado' => $this->estado,
            'fecha_creacion' => $this->fecha_creacion?->format('Y-m-d H:i:s'),
            'fecha_publicacion' => $this->fecha_publicacion?->format('Y-m-d H:i:s'),
            'fecha_vencimiento' => $this->fecha_vencimiento?->format('Y-m-d H:i:s'),
            'postulaciones' => (int) ($this->postulaciones_count ?? 0),
            'en_revision' => (int) ($this->en_revision_count ?? 0),
            'preseleccionados' => (int) ($this->preseleccionados_count ?? 0),
        ];

        if ($detailed) {
            $data['requisitos'] = $this->requisitos->map(static fn ($req) => [
                'id_catalogo_item' => (int) $req->id_catalogo_item,
                'obligatorio' => (int) $req->obligatorio,
                'nivel_requerido' => $req->nivel_requerido,
                'nombre' => $req->catalogoItem?->nombre,
                'categoria' => $req->catalogoItem?->categoria,
            ])->values()->all();

            $data['reclutadores'] = $this->reclutadores->map(static fn ($rec) => [
                'id_reclutador' => (int) $rec->id_reclutador,
                'nombre_completo' => $rec->usuario?->nombre_completo,
                'estado' => $rec->usuario?->estado,
            ])->values()->all();

            $data['candidatos'] = $this->postulaciones->map(static fn ($post) => [
                'id_postulacion' => (int) $post->id_postulacion,
                'estado' => $post->estado,
                'fecha_postulacion' => $post->fecha_postulacion?->format('Y-m-d H:i:s'),
                'nombre_completo' => $post->postulante?->usuario?->nombre_completo,
                'titular_profesional' => $post->postulante?->titular_profesional,
            ])->values()->all();
        }

        return $data;
    }
}
