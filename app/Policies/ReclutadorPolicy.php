<?php

namespace App\Policies;

use App\Models\Reclutador;
use App\Models\Usuario;

class ReclutadorPolicy
{
    public function view(Usuario $usuario, Reclutador $reclutador): bool
    {
        return $this->belongsToSameEmpresa($usuario, $reclutador);
    }

    public function create(Usuario $usuario): bool
    {
        $empresa = $usuario->empresa;
        return $empresa !== null && !$empresa->suspendida;
    }

    public function update(Usuario $usuario, Reclutador $reclutador): bool
    {
        return $this->belongsToSameEmpresa($usuario, $reclutador);
    }

    private function belongsToSameEmpresa(Usuario $usuario, Reclutador $reclutador): bool
    {
        $empresa = $usuario->empresa;
        if (!$empresa || $empresa->suspendida) {
            return false;
        }

        return (int) $empresa->id_empresa === (int) $reclutador->id_empresa;
    }
}
