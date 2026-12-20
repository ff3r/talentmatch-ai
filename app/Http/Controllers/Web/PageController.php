<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    private const PAGES = [
        'auth' => [
            'login',
            'registro-empresa',
            'registro-postulante',
            'activar-cuenta',
        ],
        'empresa' => [
            'dashboard',
            'ofertas',
            'oferta-formulario',
            'oferta-detalle',
            'reclutadores',
            'reclutador-detalle',
            'perfil',
            'configuracion',
        ],
        'postulante' => [
            'dashboard',
            'perfil',
            'ofertas-disponibles',
            'oferta-detalle',
            'aplicaciones',
        ],
        'reclutador' => [
            'dashboard',
            'ofertas',
            'candidatos',
            'candidato-detalle',
            'matching',
        ],
        'admin' => [
            'dashboard',
            'usuarios',
            'catalogos',
            'parametros',
            'evaluacion-ia',
        ],
    ];

    public function landing(): View
    {
        return view('index');
    }

    public function show(string $section, string $page): View
    {
        $permitidas = self::PAGES[$section] ?? null;
        if ($permitidas === null || !in_array($page, $permitidas, true)) {
            abort(404);
        }

        return view("{$section}.{$page}");
    }

    public function redirectLegacy(Request $request, ?string $section = null, ?string $page = null): RedirectResponse
    {
        $destino = $section === null ? url('/') : url("/{$section}/{$page}");
        $query = $request->getQueryString();
        if ($query !== null && $query !== '') {
            $destino .= '?' . $query;
        }

        return redirect()->to($destino, 302);
    }
}
