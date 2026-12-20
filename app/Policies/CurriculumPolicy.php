<?php

namespace App\Policies;

use App\Models\Curriculum;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class CurriculumPolicy
{
    public function download(Usuario $usuario, Curriculum $curriculum): bool
    {
        $rol = strtolower((string) ($usuario->rol?->nombre ?? ''));

        if ($rol === 'postulante') {
            $postulante = $usuario->postulante;
            return $postulante !== null && (int) $curriculum->id_postulante === (int) $postulante->id_postulante;
        }

        if ($rol === 'empresa') {
            $empresa = $usuario->empresa;
            if (!$empresa || $empresa->suspendida) {
                return false;
            }

            return DB::table('postulacion as p')
                ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'p.id_oferta_laboral')
                ->where('p.id_curriculum', $curriculum->id_curriculum)
                ->where('o.id_empresa', $empresa->id_empresa)
                ->exists();
        }

        if ($rol === 'reclutador') {
            $reclutador = $usuario->reclutador;
            if (!$reclutador) {
                return false;
            }

            return DB::table('postulacion as p')
                ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'p.id_oferta_laboral')
                ->where('p.id_curriculum', $curriculum->id_curriculum)
                ->where('o.id_empresa', $reclutador->id_empresa)
                ->whereExists(function ($query) use ($reclutador) {
                    $query->selectRaw('1')
                        ->from('oferta_reclutador as a')
                        ->whereColumn('a.id_oferta_laboral', 'o.id_oferta_laboral')
                        ->where('a.id_reclutador', $reclutador->id_reclutador);
                })
                ->exists();
        }

        return false;
    }
}
