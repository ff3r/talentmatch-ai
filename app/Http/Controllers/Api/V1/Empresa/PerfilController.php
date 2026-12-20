<?php

namespace App\Http\Controllers\Api\V1\Empresa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\UpdatePerfilRequest;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * @group Empresa
 */
class PerfilController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $empresa = $usuario->empresa;

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => [
                'razon_social' => $empresa->razon_social,
                'ruc' => $empresa->ruc,
                'sector_industrial' => $empresa->sector_industrial,
                'ubicacion_sede' => $empresa->ubicacion_sede,
                'sitio_web' => $empresa->sitio_web,
                'estado_verificacion' => $empresa->estado_verificacion,
                'email' => $usuario->email,
                'telefono' => $usuario->telefono,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function update(UpdatePerfilRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $empresa = $usuario->empresa;
        $data = $request->validated();

        if ($request->has('password_actual')) {
            $actual = (string) $data['password_actual'];
            $nueva = (string) $data['password'];

            $actualizada = DB::transaction(function () use ($usuario, $actual, $nueva) {
                $lockedUser = Usuario::query()
                    ->where('id_usuario', $usuario->id_usuario)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (strlen($actual) > 72 || str_contains($actual, "\0") || !password_verify($actual, $lockedUser->password_hash)) {
                    return false;
                }

                $lockedUser->update(['password_hash' => Hash::make($nueva)]);
                $this->auditService->registrar(
                    'seguridad',
                    'cambio_password',
                    $lockedUser->email,
                    null,
                    'Cambio de contraseña.',
                    'OK',
                    (int) $lockedUser->id_usuario
                );

                return true;
            });

            if (!$actualizada) {
                return response()->json([
                    'success' => false,
                    'message' => 'La contraseña actual es incorrecta.',
                    'errors' => ['password_actual' => ['La contraseña actual es incorrecta.']],
                    'timestamp' => now()->toIso8601String(),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Contraseña actualizada.',
                'data' => null,
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        DB::transaction(function () use ($usuario, $empresa, $data) {
            Empresa::query()
                ->where('id_empresa', $empresa->id_empresa)
                ->update([
                    'razon_social' => $data['razon_social'],
                    'ubicacion_sede' => $data['ubicacion_sede'],
                    'sector_industrial' => ($data['sector_industrial'] ?? '') !== '' ? $data['sector_industrial'] : null,
                    'sitio_web' => ($data['sitio_web'] ?? '') !== '' ? $data['sitio_web'] : null,
                ]);

            Usuario::query()
                ->where('id_usuario', $usuario->id_usuario)
                ->update([
                    'nombre_completo' => $data['razon_social'],
                    'telefono' => ($data['telefono'] ?? '') !== '' ? $data['telefono'] : null,
                ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Perfil actualizado.',
            'data' => null,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
