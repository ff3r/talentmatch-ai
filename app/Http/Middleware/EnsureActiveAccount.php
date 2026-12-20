<?php

namespace App\Http\Middleware;

use App\Services\AuthAccountService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function __construct(
        private readonly AuthAccountService $accountService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Necesitas iniciar sesión.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 401);
        }

        $account = $this->accountService->resolveForUser($user);
        $currentToken = $user->currentAccessToken();
        $isBearerToken = $currentToken instanceof PersonalAccessToken;

        // controla la expiracion por inactividad solo en sesiones web con cookie
        if (!$isBearerToken && $request->hasSession()) {
            $ultimaActividad = $request->session()->get('ultima_actividad');
            $timeoutMinutes = $this->accountService->getSessionTimeoutMinutes($account);
            $ahora = now()->timestamp;

            if (is_int($ultimaActividad) && ($ahora - $ultimaActividad) >= ($timeoutMinutes * 60)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return response()->json([
                    'success' => false,
                    'message' => 'La sesión venció por inactividad.',
                    'errors' => null,
                    'timestamp' => now()->toIso8601String(),
                ], 401);
            }
        }

        if (!$this->accountService->isAccountEnabled($account)) {
            if ($isBearerToken) {
                $currentToken->delete();
            } elseif ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'success' => false,
                'message' => 'La cuenta no está habilitada.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 403);
        }

        if (!$isBearerToken && $request->hasSession()) {
            $request->session()->put('ultima_actividad', now()->timestamp);
        }

        $request->attributes->set('auth_context', $this->accountService->formatSessionData($account));

        return $next($request);
    }
}
