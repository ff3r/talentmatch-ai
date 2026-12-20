<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmpresaEstadoRequest;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @group Administrador
 */
class EmpresaController extends Controller
{
    public function __construct(
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        $estado = trim((string) $request->query('estado', ''));
        $q = trim((string) $request->query('q', ''));

        $where = [];
        $bindings = [];

        if ($estado === 'suspendida') {
            $where[] = 'e.suspendida = 1';
        } elseif (in_array($estado, ['pendiente', 'verificada'], true)) {
            $where[] = 'e.estado_verificacion = ?';
            $bindings[] = $estado;
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(e.razon_social LIKE ? OR e.ruc LIKE ? OR u.email LIKE ?)';
            array_push($bindings, $like, $like, $like);
        }

        $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $rows = DB::select("
            SELECT
                e.id_empresa,
                e.id_usuario,
                e.ruc,
                e.razon_social,
                e.sector_industrial,
                e.ubicacion_sede,
                e.sitio_web,
                e.estado_verificacion,
                e.suspendida,
                e.observacion_verificacion,
                e.fecha_verificacion,
                e.id_usuario_verificador,
                verificador.nombre_completo AS verificador,
                e.created_at,
                u.email,
                u.telefono,
                u.estado AS estado_usuario,
                (SELECT COUNT(*) FROM reclutador AS r WHERE r.id_empresa = e.id_empresa) AS total_reclutadores,
                (SELECT COUNT(*) FROM oferta_laboral AS o WHERE o.id_empresa = e.id_empresa) AS total_ofertas
            FROM empresa AS e
            INNER JOIN usuario AS u ON e.id_usuario = u.id_usuario
            LEFT JOIN usuario AS verificador ON verificador.id_usuario = e.id_usuario_verificador
            {$sqlWhere}
            ORDER BY FIELD(e.estado_verificacion, 'pendiente', 'verificada'), e.id_empresa DESC
        ", $bindings);

        $empresas = array_map(static function ($row) {
            $emp = (array) $row;
            $emp['id_empresa'] = (int) $emp['id_empresa'];
            $emp['id_usuario'] = (int) $emp['id_usuario'];
            $emp['suspendida'] = (int) $emp['suspendida'];
            $emp['total_reclutadores'] = (int) $emp['total_reclutadores'];
            $emp['total_ofertas'] = (int) $emp['total_ofertas'];
            $emp['reclutadores'] = [];

            return $emp;
        }, $rows);

        $ids = array_column($empresas, 'id_empresa');
        if ($ids) {
            $reclutadoresPorEmpresa = DB::table('reclutador as r')
                ->join('usuario as u', 'r.id_usuario', '=', 'u.id_usuario')
                ->whereIn('r.id_empresa', $ids)
                ->orderBy('r.id_reclutador')
                ->get(['r.id_empresa', 'u.nombre_completo', 'u.email', 'r.cargo_empresa', 'u.estado'])
                ->groupBy('id_empresa');

            foreach ($empresas as &$emp) {
                $emp['reclutadores'] = ($reclutadoresPorEmpresa[$emp['id_empresa']] ?? collect())
                    ->map(fn ($r) => [
                        'nombre_completo' => $r->nombre_completo,
                        'email' => $r->email,
                        'cargo_empresa' => $r->cargo_empresa,
                        'estado' => $r->estado,
                    ])
                    ->values()
                    ->all();
            }
            unset($emp);
        }

        return response()->json([
            'success' => true,
            'message' => 'Empresas obtenidas correctamente',
            'data' => $empresas,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function update(UpdateEmpresaEstadoRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $idEmpresa = (int) $validated['id_empresa'];
        $verificacion = $validated['estado_verificacion'] ?? null;
        $suspendida = array_key_exists('suspendida', $validated) && $validated['suspendida'] !== null
            ? (bool) $validated['suspendida']
            : null;
        $motivo = trim((string) ($validated['motivo'] ?? ''));
        $actor = $request->user();
        $actorNombre = $actor->nombre_completo ?: $actor->email;

        $resultado = DB::transaction(function () use ($request, $idEmpresa, $verificacion, $suspendida, $motivo, $actor, $actorNombre) {
            $empresa = DB::table('empresa')
                ->select(['id_empresa', 'id_usuario', 'razon_social', 'estado_verificacion', 'suspendida'])
                ->where('id_empresa', $idEmpresa)
                ->lockForUpdate()
                ->first();

            if (!$empresa) {
                return null;
            }

            if ($verificacion !== null) {
                $observacion = $request->has('observacion_verificacion')
                    ? trim((string) $request->input('observacion_verificacion', ''))
                    : $motivo;

                DB::table('empresa')
                    ->where('id_empresa', $idEmpresa)
                    ->update([
                        'estado_verificacion' => $verificacion,
                        'observacion_verificacion' => $observacion === '' ? null : $observacion,
                        'fecha_verificacion' => now('UTC')->format('Y-m-d H:i:s'),
                        'id_usuario_verificador' => $actor->id_usuario,
                    ]);

                $accion = 'Revisión de RUC';
                $detalle = 'Verificación: ' . $empresa->estado_verificacion . ' → ' . $verificacion . ($observacion !== '' ? '. ' . $observacion : '');
            } else {
                DB::table('empresa')
                    ->where('id_empresa', $idEmpresa)
                    ->update(['suspendida' => $suspendida ? 1 : 0]);

                // mantiene sincronizado el acceso de la cuenta corporativa con la suspension
                DB::table('usuario')
                    ->where('id_usuario', $empresa->id_usuario)
                    ->update(['estado' => $suspendida ? 'inactivo' : 'activo']);

                $accion = $suspendida ? 'Suspensión de Empresa' : 'Reactivación de Empresa';
                $detalle = $motivo !== '' ? $motivo : $accion;
            }

            $this->audit->registrar(
                'empresa',
                $accion,
                $actorNombre,
                $empresa->razon_social,
                $detalle,
                'OK',
                (int) $actor->id_usuario
            );

            return [
                'id_empresa' => $idEmpresa,
                'estado_verificacion' => $verificacion ?? $empresa->estado_verificacion,
                'suspendida' => (int) ($suspendida ?? $empresa->suspendida),
            ];
        });

        if ($resultado === null) {
            return response()->json([
                'success' => false,
                'message' => 'Empresa no encontrada.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Empresa actualizada.',
            'data' => $resultado,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
