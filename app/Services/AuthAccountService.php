<?php

namespace App\Services;

use App\Models\ParametroSistema;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class AuthAccountService
{
    public function getAccountAccess(int $idUsuario): ?array
    {
        $row = DB::table('usuario as u')
            ->join('rol as r', 'r.id_rol', '=', 'u.id_rol')
            ->leftJoin('reclutador as rec', function ($join) {
                $join->on('rec.id_usuario', '=', 'u.id_usuario')
                    ->where('r.nombre', '=', 'Reclutador');
            })
            ->leftJoin('empresa as e', function ($join) {
                $join->on(function ($clause) {
                    $clause->on('e.id_usuario', '=', 'u.id_usuario')
                        ->where('r.nombre', '=', 'Empresa');
                })->orOn(function ($clause) {
                    $clause->on('e.id_empresa', '=', 'rec.id_empresa')
                        ->where('r.nombre', '=', 'Reclutador');
                });
            })
            ->leftJoin('postulante as p', function ($join) {
                $join->on('p.id_usuario', '=', 'u.id_usuario')
                    ->where('r.nombre', '=', 'Postulante');
            })
            ->leftJoin('parametro_sistema as ps', function ($join) {
                $join->where('ps.clave', '=', 'session_timeout_min');
            })
            ->where('u.id_usuario', $idUsuario)
            ->select([
                'u.id_usuario',
                'u.email',
                'u.nombre_completo',
                'u.estado',
                DB::raw('LOWER(r.nombre) as rol'),
                'e.id_empresa',
                'e.suspendida',
                'rec.id_reclutador',
                'rec.numero_documento as documento_reclutador',
                'p.id_postulante',
                'ps.valor as session_timeout_min',
            ])
            ->first();

        return $row ? (array) $row : null;
    }

    public function isAccountEnabled(?array $account): bool
    {
        if (!$account || $account['estado'] !== 'activo' || (int) ($account['suspendida'] ?? 0) !== 0) {
            return false;
        }

        return match ($account['rol']) {
            'empresa' => $account['id_empresa'] !== null,
            'reclutador' => $account['id_empresa'] !== null
                && $account['id_reclutador'] !== null
                && $account['documento_reclutador'] !== null,
            'postulante' => $account['id_postulante'] !== null,
            'administrador' => true,
            default => false,
        };
    }

    public function formatSessionData(array $account): array
    {
        return [
            'usuario' => [
                'id_usuario' => (int) $account['id_usuario'],
                'email' => $account['email'],
                'nombre_completo' => $account['nombre_completo'],
                'rol' => $account['rol'],
            ],
            'perfil' => [
                'id_empresa' => $account['id_empresa'] === null ? null : (int) $account['id_empresa'],
                'id_reclutador' => $account['id_reclutador'] === null ? null : (int) $account['id_reclutador'],
                'id_postulante' => $account['id_postulante'] === null ? null : (int) $account['id_postulante'],
            ],
        ];
    }

    public function getSessionTimeoutMinutes(?array $account = null): int
    {
        $raw = $account['session_timeout_min']
            ?? ParametroSistema::query()->where('clave', 'session_timeout_min')->value('valor');

        $timeout = filter_var($raw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 480],
        ]);

        return $timeout === false ? 60 : (int) $timeout;
    }

    public function getMaxLoginAttempts(): int
    {
        $raw = ParametroSistema::query()->where('clave', 'max_intentos_login')->value('valor');
        return max(1, (int) ($raw ?: 5));
    }

    public function resolveForUser(Usuario $user): ?array
    {
        return $this->getAccountAccess((int) $user->id_usuario);
    }
}
