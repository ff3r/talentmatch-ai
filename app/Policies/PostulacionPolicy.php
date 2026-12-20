<?php

namespace App\Policies;

use App\Models\Postulacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class PostulacionPolicy
{
    public function manageAsReclutador(Usuario $usuario, Postulacion $postulacion): bool
    {
        $reclutador = $usuario->reclutador;
        if (!$reclutador) {
            return false;
        }

        return DB::table('oferta_laboral as o')
            ->join('oferta_reclutador as a', function ($join) {
                $join->on('a.id_oferta_laboral', '=', 'o.id_oferta_laboral')
                    ->on('a.id_empresa', '=', 'o.id_empresa');
            })
            ->where('o.id_oferta_laboral', $postulacion->id_oferta_laboral)
            ->where('a.id_empresa', $reclutador->id_empresa)
            ->where('a.id_reclutador', $reclutador->id_reclutador)
            ->exists();
    }
}
