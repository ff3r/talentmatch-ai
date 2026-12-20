<?php

namespace App\Policies;

use App\Models\OfertaLaboral;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class OfertaPolicy
{
    public function view(Usuario $usuario, OfertaLaboral $oferta): bool
    {
        return $this->belongsToSameEmpresa($usuario, $oferta);
    }

    public function create(Usuario $usuario): bool
    {
        $empresa = $usuario->empresa;
        return $empresa !== null && !$empresa->suspendida;
    }

    public function update(Usuario $usuario, OfertaLaboral $oferta): bool
    {
        return $this->belongsToSameEmpresa($usuario, $oferta);
    }

    public function manageAsReclutador(Usuario $usuario, OfertaLaboral $oferta): bool
    {
        $reclutador = $usuario->reclutador;
        if (!$reclutador || (int) $reclutador->id_empresa !== (int) $oferta->id_empresa) {
            return false;
        }

        return DB::table('oferta_reclutador')
            ->where('id_oferta_laboral', $oferta->id_oferta_laboral)
            ->where('id_reclutador', $reclutador->id_reclutador)
            ->where('id_empresa', $reclutador->id_empresa)
            ->exists();
    }

    private function belongsToSameEmpresa(Usuario $usuario, OfertaLaboral $oferta): bool
    {
        $empresa = $usuario->empresa;
        if (!$empresa || $empresa->suspendida) {
            return false;
        }

        return (int) $empresa->id_empresa === (int) $oferta->id_empresa;
    }
}
