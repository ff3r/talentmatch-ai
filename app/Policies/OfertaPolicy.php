<?php

namespace App\Policies;

use App\Models\OfertaLaboral;
use App\Models\Usuario;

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

    private function belongsToSameEmpresa(Usuario $usuario, OfertaLaboral $oferta): bool
    {
        $empresa = $usuario->empresa;
        if (!$empresa || $empresa->suspendida) {
            return false;
        }

        return (int) $empresa->id_empresa === (int) $oferta->id_empresa;
    }
}
