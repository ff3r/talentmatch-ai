<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCuentaEstadoRequest;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Administrador
 */
class CuentaController extends Controller
{
    public function __construct(
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $soloSuspendidas = (string) $request->query('solo_suspendidas', '') === '1';

        if ($q === '' && !$soloSuspendidas) {
            return response()->json([
                'success' => true,
                'message' => 'Ingrese un correo electrónico o documento para buscar una cuenta',
                'data' => [],
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $where = ["LOWER(r.nombre) <> 'administrador'"];
        $bindings = [];

        if ($soloSuspendidas) {
            $where[] = "u.estado = 'inactivo'";
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(u.email LIKE ? OR u.nombre_completo LIKE ? OR p.numero_documento LIKE ? OR rec.numero_documento LIKE ? OR e.ruc LIKE ?)';
            array_push($bindings, $like, $like, $like, $like, $like);
        }

        $sqlWhere = 'WHERE ' . implode(' AND ', $where);

        $rows = DB::select("
            SELECT
                u.id_usuario,
                u.email,
                u.nombre_completo,
                u.telefono,
                u.estado,
                u.created_at,
                r.nombre AS rol_nombre,
                COALESCE(p.numero_documento, rec.numero_documento, e.ruc, '') AS documento,
                COALESCE(p.titular_profesional, rec.cargo_empresa, e.razon_social, '') AS detalle_perfil
            FROM usuario AS u
            INNER JOIN rol AS r ON u.id_rol = r.id_rol
            LEFT JOIN postulante AS p ON p.id_usuario = u.id_usuario
            LEFT JOIN reclutador AS rec ON rec.id_usuario = u.id_usuario
            LEFT JOIN empresa AS e ON e.id_usuario = u.id_usuario
            {$sqlWhere}
            ORDER BY u.id_usuario DESC
            LIMIT 25
        ", $bindings);

        $cuentas = array_map(static function ($row) {
            $item = (array) $row;
            $item['id_usuario'] = (int) $item['id_usuario'];

            return $item;
        }, $rows);

        return response()->json([
            'success' => true,
            'message' => 'Búsqueda de cuentas completada',
            'data' => $cuentas,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function update(UpdateCuentaEstadoRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $idUsuario = (int) $validated['id_usuario'];
        $nuevoEstado = $validated['estado'];
        $motivo = trim((string) ($validated['motivo'] ?? ''));
        $actor = $request->user();
        $actorNombre = $actor->nombre_completo ?: $actor->email;

        $resultado = DB::transaction(function () use ($idUsuario, $nuevoEstado, $motivo, $actor, $actorNombre) {
            // bloquea empresa vinculada antes del usuario para evitar bloqueos cruzados
            DB::table('empresa')->where('id_usuario', $idUsuario)->lockForUpdate()->first();

            $user = DB::table('usuario as u')
                ->join('rol as r', 'u.id_rol', '=', 'r.id_rol')
                ->select(['u.id_usuario', 'u.email', 'u.nombre_completo', 'u.estado', 'r.nombre as rol_nombre'])
                ->where('u.id_usuario', $idUsuario)
                ->lockForUpdate()
                ->first();

            if (!$user) {
                return ['error' => 'Cuenta no encontrada', 'status' => 404];
            }

            $rolLower = strtolower((string) $user->rol_nombre);
            if ($rolLower === 'administrador') {
                return ['error' => 'Las cuentas administrativas no se pueden modificar desde soporte', 'status' => 403];
            }

            if ($nuevoEstado === 'activo' && $rolLower === 'reclutador') {
                $doc = DB::table('reclutador')
                    ->where('id_usuario', $idUsuario)
                    ->value('numero_documento');

                if (!$doc) {
                    return ['error' => 'El reclutador debe activar su cuenta con la invitación.', 'status' => 409];
                }
            }

            DB::table('usuario')
                ->where('id_usuario', $idUsuario)
                ->update(['estado' => $nuevoEstado]);

            if ($rolLower === 'empresa') {
                DB::table('empresa')
                    ->where('id_usuario', $idUsuario)
                    ->update(['suspendida' => $nuevoEstado === 'inactivo' ? 1 : 0]);
            }

            $accion = $nuevoEstado === 'inactivo' ? 'Suspensión de Cuenta' : 'Reactivación de Cuenta';
            $detalle = $motivo !== ''
                ? $motivo
                : "Cuenta {$user->email} actualizada a estado {$nuevoEstado} desde soporte";

            $this->audit->registrar(
                'cuenta',
                $accion,
                $actorNombre,
                $user->email,
                $detalle,
                'OK',
                (int) $actor->id_usuario
            );

            return [
                'data' => [
                    'id_usuario' => $idUsuario,
                    'estado' => $nuevoEstado,
                ],
            ];
        });

        if (isset($resultado['error'])) {
            return response()->json([
                'success' => false,
                'message' => $resultado['error'],
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], $resultado['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Estado de cuenta actualizado correctamente',
            'data' => $resultado['data'],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
