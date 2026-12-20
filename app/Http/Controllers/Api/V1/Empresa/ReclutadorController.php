<?php

namespace App\Http\Controllers\Api\V1\Empresa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\InviteReclutadorRequest;
use App\Http\Requests\Empresa\ToggleReclutadorEstadoRequest;
use App\Http\Requests\Empresa\UpdateReclutadorRequest;
use App\Http\Resources\Empresa\ReclutadorResource;
use App\Models\Reclutador;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

/**
 * @group Empresa
 */
class ReclutadorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $idEmpresa = (int) $request->user()->empresa->id_empresa;

        $reclutadores = Reclutador::query()
            ->with('usuario')
            ->where('id_empresa', $idEmpresa)
            ->orderByDesc('id_usuario')
            ->get();

        foreach ($reclutadores as $rec) {
            $rec->ofertas_activas_count = (int) DB::table('oferta_reclutador as a')
                ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'a.id_oferta_laboral')
                ->where('a.id_reclutador', $rec->id_reclutador)
                ->where('o.estado', 'activa')
                ->count();

            $rec->en_proceso_count = (int) DB::table('oferta_reclutador as a')
                ->join('postulacion as p', 'p.id_oferta_laboral', '=', 'a.id_oferta_laboral')
                ->where('a.id_reclutador', $rec->id_reclutador)
                ->whereIn('p.estado', ['enviada', 'en_revision', 'preseleccionado', 'entrevista'])
                ->count();
        }

        return response()->json([
            'success' => true,
            'message' => 'Equipo de reclutadores obtenido con éxito',
            'data' => ReclutadorResource::collection($reclutadores)->resolve(),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $reclutador = Reclutador::query()->with('usuario')->find($id);
        if (!$reclutador) {
            return $this->error('Reclutador no encontrado.', 404);
        }

        Gate::authorize('view', $reclutador);

        $idEmpresa = (int) $request->user()->empresa->id_empresa;

        $reclutador->ofertas_activas_count = (int) DB::table('oferta_reclutador as a')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'a.id_oferta_laboral')
            ->where('a.id_reclutador', $reclutador->id_reclutador)
            ->where('o.estado', 'activa')
            ->count();

        $reclutador->en_proceso_count = (int) DB::table('oferta_reclutador as a')
            ->join('postulacion as p', 'p.id_oferta_laboral', '=', 'a.id_oferta_laboral')
            ->where('a.id_reclutador', $reclutador->id_reclutador)
            ->whereIn('p.estado', ['enviada', 'en_revision', 'preseleccionado', 'entrevista'])
            ->count();

        $data = (new ReclutadorResource($reclutador))->resolve();

        $data['ofertas'] = DB::table('oferta_reclutador as a')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'a.id_oferta_laboral')
            ->where('a.id_reclutador', $reclutador->id_reclutador)
            ->where('a.id_empresa', $idEmpresa)
            ->select([
                'o.id_oferta_laboral',
                'o.titulo_puesto',
                'o.estado',
                'o.modalidad',
                'o.ubicacion',
                DB::raw('(SELECT COUNT(*) FROM postulacion p WHERE p.id_oferta_laboral = o.id_oferta_laboral) as postulaciones'),
            ])
            ->orderByDesc('o.fecha_creacion')
            ->get()
            ->all();

        $data['entrevistas'] = (int) DB::table('entrevista as i')
            ->join('postulacion as p', 'p.id_postulacion', '=', 'i.id_postulacion')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'p.id_oferta_laboral')
            ->where('i.id_reclutador', $reclutador->id_reclutador)
            ->where('o.id_empresa', $idEmpresa)
            ->where('i.estado', 'programada')
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $data,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(InviteReclutadorRequest $request): JsonResponse
    {
        Gate::authorize('create', Reclutador::class);

        $empresa = $request->user()->empresa;
        $data = $request->validated();
        $nombreCompleto = $data['nombres'] . ' ' . $data['apellidos'];
        $token = bin2hex(random_bytes(16));
        $expiraUtc = now('UTC')->addHours(48)->format('Y-m-d H:i:s');

        try {
            $result = DB::transaction(function () use ($empresa, $data, $nombreCompleto, $token, $expiraUtc) {
                $usuario = Usuario::query()->create([
                    'id_rol' => 2,
                    'email' => $data['email'],
                    'password_hash' => Hash::make(bin2hex(random_bytes(8))),
                    'nombre_completo' => $nombreCompleto,
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'estado' => 'pendiente',
                    'token_activacion' => $token,
                    'token_expira_at' => $expiraUtc,
                ]);

                $reclutador = Reclutador::query()->create([
                    'id_usuario' => $usuario->id_usuario,
                    'id_empresa' => $empresa->id_empresa,
                    'numero_documento' => null,
                    'cargo_empresa' => $data['cargo'],
                    'area_departamento' => 'Recursos Humanos y Atracción de Talento',
                ]);

                return [
                    'id_usuario' => (int) $usuario->id_usuario,
                    'id_reclutador' => (int) $reclutador->id_reclutador,
                ];
            });
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return $this->error('El correo o documento de identificación ya está registrado.', 409);
            }
            throw $e;
        }

        $query = http_build_query([
            'token' => $token,
            'email' => $data['email'],
            'empresa' => $empresa->razon_social,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invitación de reclutador registrada exitosamente.',
            'data' => [
                'id_usuario' => $result['id_usuario'],
                'id_reclutador' => $result['id_reclutador'],
                'nombre' => $nombreCompleto,
                'email' => $data['email'],
                'estado' => 'pendiente',
                'empresa' => $empresa->razon_social,
                'link_activacion' => "auth/activar-cuenta?{$query}",
            ],
            'timestamp' => now()->toIso8601String(),
        ], 201);
    }

    public function update(UpdateReclutadorRequest $request, int $id): JsonResponse
    {
        $reclutador = Reclutador::query()->find($id);
        if (!$reclutador) {
            return $this->error('Reclutador no encontrado.', 404);
        }

        Gate::authorize('update', $reclutador);

        $data = $request->validated();
        $reclutador->update([
            'cargo_empresa' => $data['cargo_empresa'],
            'area_departamento' => ($data['area_departamento'] ?? '') !== '' ? $data['area_departamento'] : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perfil de reclutador actualizado.',
            'data' => null,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function toggleEstado(ToggleReclutadorEstadoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $idUsuario = (int) $data['id_usuario'];
        $nuevoEstado = $data['estado'];

        $reclutador = Reclutador::query()->where('id_usuario', $idUsuario)->first();
        if (!$reclutador) {
            return $this->error('Reclutador no encontrado.', 404);
        }

        Gate::authorize('update', $reclutador);

        if ($nuevoEstado === 'activo' && $reclutador->numero_documento === null) {
            return $this->error('El reclutador no está disponible para este cambio.', 409);
        }

        Usuario::query()
            ->where('id_usuario', $idUsuario)
            ->update([
                'estado' => $nuevoEstado,
                'token_activacion' => null,
                'token_expira_at' => null,
            ]);

        return response()->json([
            'success' => true,
            'message' => "Estado del reclutador actualizado a '{$nuevoEstado}'",
            'data' => [
                'id_usuario' => $idUsuario,
                'nuevo_estado' => $nuevoEstado,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => null,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }
}
