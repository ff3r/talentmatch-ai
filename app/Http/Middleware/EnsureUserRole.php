<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $permitidos = [];
        foreach ($roles as $grupo) {
            foreach (preg_split('/[|,]/', $grupo) ?: [] as $rol) {
                $limpio = strtolower(trim($rol));
                if ($limpio !== '') {
                    $permitidos[] = $limpio;
                }
            }
        }

        $context = $request->attributes->get('auth_context');
        $rolActual = $context['usuario']['rol'] ?? strtolower((string) ($request->user()?->rol?->nombre ?? ''));

        if ($rolActual === '' || !in_array($rolActual, $permitidos, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta no tiene permiso para esta operación.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 403);
        }

        return $next($request);
    }
}
