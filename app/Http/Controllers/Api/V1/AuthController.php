<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateAccountRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterEmpresaRequest;
use App\Http\Requests\Auth\RegisterPostulanteRequest;
use App\Models\AuditoriaEvento;
use App\Models\Empresa;
use App\Models\Postulante;
use App\Models\Usuario;
use App\Services\AuditService;
use App\Services\AuthAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

/**
 * @group Autenticacion
 */
class AuthController extends Controller
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function __construct(
        private readonly AuthAccountService $accountService,
        private readonly AuditService $auditService
    ) {}

    /**
     * inicio de sesion con cookie sanctum o token bearer
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $password = (string) $request->validated('password');
        $ip = $this->auditService->obtenerIpCliente();
        $locks = [
            'tm_login_' . sha1('email:' . $email),
            'tm_login_' . sha1('ip:' . $ip),
        ];
        $acquired = [];

        try {
            // serializa intentos simultaneos por correo e ip para evitar condicion de carrera
            foreach ($locks as $clave) {
                $row = DB::selectOne('SELECT GET_LOCK(?, 5) AS locked', [$clave]);
                if ((int) ($row->locked ?? 0) !== 1) {
                    return $this->error('Intenta iniciar sesión nuevamente.', 503);
                }
                $acquired[] = $clave;
            }

            $maxIntentos = $this->accountService->getMaxLoginAttempts();
            $ventana = now('UTC')->subMinutes(15)->format('Y-m-d H:i:s');

            $intentosRecientes = AuditoriaEvento::query()
                ->where('categoria', 'seguridad')
                ->where('accion', 'login_fallido')
                ->where('created_at', '>', $ventana)
                ->where(function ($query) use ($email, $ip) {
                    $query->where('entidad_objetivo', $email)
                        ->orWhere('ip_origen', $ip);
                })
                ->count();

            if ($intentosRecientes >= $maxIntentos) {
                $this->auditService->registrar(
                    'seguridad',
                    'login_limitado',
                    $email,
                    $email,
                    'Límite de intentos.',
                    'DENEGADO'
                );

                return $this->error('Demasiados intentos. Vuelve a intentarlo en 15 minutos.', 429);
            }

            $usuario = Usuario::query()->where('email', $email)->first();
            $hash = $usuario?->password_hash ?: self::DUMMY_HASH;
            $passwordValida = $usuario !== null
                && strlen($password) <= 72
                && !str_contains($password, "\0")
                && password_verify($password, $hash);

            if (!$passwordValida) {
                $this->auditService->registrar(
                    'seguridad',
                    'login_fallido',
                    $email,
                    $email,
                    'Credenciales inválidas.',
                    'DENEGADO'
                );

                return $this->error('Correo o contraseña incorrectos.', 401);
            }

            $account = $this->accountService->resolveForUser($usuario);
            if (!$this->accountService->isAccountEnabled($account)) {
                $this->auditService->registrar(
                    'seguridad',
                    'login_fallido',
                    $email,
                    $email,
                    'Cuenta no habilitada.',
                    'DENEGADO',
                    (int) $usuario->id_usuario
                );

                return $this->error('La cuenta no está habilitada.', 403);
            }

            $sessionData = $this->accountService->formatSessionData($account);

            if ($request->hasSession()) {
                Auth::guard('web')->login($usuario);
                $request->session()->regenerate();
                $request->session()->put('ultima_actividad', now()->timestamp);
                $sessionData['csrf_token'] = $request->session()->token();
            }

            $emitirToken = !$request->hasSession()
                || $request->boolean('emitir_token')
                || $request->filled('device_name');

            if ($emitirToken) {
                $deviceName = trim((string) ($request->validated('device_name') ?: 'api-client'));
                $sessionData['token'] = $usuario->createToken($deviceName)->plainTextToken;
                $sessionData['token_type'] = 'Bearer';
            }

            $this->auditService->registrar(
                'seguridad',
                'login_exitoso',
                $account['nombre_completo'] ?: $email,
                $email,
                'Inicio de sesión.',
                'OK',
                (int) $usuario->id_usuario
            );

            return $this->success($sessionData, 'Sesión iniciada.');
        } catch (Throwable $e) {
            Log::error('Error en login: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        } finally {
            foreach ($acquired as $clave) {
                try {
                    DB::selectOne('SELECT RELEASE_LOCK(?)', [$clave]);
                } catch (Throwable) {
                }
            }
        }
    }

    public function me(Request $request): JsonResponse
    {
        $context = $request->attributes->get('auth_context');
        if (!$context) {
            $account = $this->accountService->resolveForUser($request->user());
            $context = $this->accountService->formatSessionData($account);
        }

        if ($request->hasSession()) {
            $context['csrf_token'] = $request->session()->token();
        }

        return $this->success($context);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $context = $request->attributes->get('auth_context');
        $usuario = $context['usuario'] ?? [
            'id_usuario' => (int) $user->id_usuario,
            'email' => $user->email,
            'nombre_completo' => $user->nombre_completo,
        ];

        try {
            $this->auditService->registrar(
                'seguridad',
                'logout',
                $usuario['nombre_completo'] ?: $usuario['email'],
                $usuario['email'],
                'Cierre de sesión.',
                'OK',
                (int) $usuario['id_usuario']
            );
        } catch (Throwable $e) {
            Log::warning('Auditoria de cierre de sesion: ' . $e->getMessage());
        }

        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->success(null, 'Sesión cerrada.');
    }

    /**
     * registro de nueva cuenta de empresa
     * @unauthenticated
     */
    public function registrarEmpresa(RegisterEmpresaRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data) {
                $usuario = Usuario::query()->create([
                    'id_rol' => 1,
                    'email' => $data['email'],
                    'password_hash' => Hash::make($data['password']),
                    'nombre_completo' => $data['razon_social'],
                    'estado' => 'activo',
                ]);

                Empresa::query()->create([
                    'id_usuario' => $usuario->id_usuario,
                    'ruc' => $data['ruc'],
                    'razon_social' => $data['razon_social'],
                    'sector_industrial' => ($data['sector_industrial'] ?? '') !== '' ? $data['sector_industrial'] : null,
                    'ubicacion_sede' => $data['ubicacion_sede'],
                    'estado_verificacion' => 'pendiente',
                ]);

                $this->auditService->registrar(
                    'seguridad',
                    'registro_empresa',
                    $data['razon_social'],
                    $data['email'],
                    'Registro de empresa.',
                    'OK',
                    (int) $usuario->id_usuario
                );
            });

            return $this->success(null, 'Empresa registrada. Ya puedes iniciar sesión.', 201);
        } catch (QueryException $e) {
            if ($this->isDuplicateKeyError($e)) {
                return $this->error('El correo o documento de identificación ya está registrado.', 409);
            }
            Log::error('Error en registro de empresa: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        } catch (Throwable $e) {
            Log::error('Error en registro de empresa: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        }
    }

    /**
     * registro de nueva cuenta de postulante
     * @unauthenticated
     */
    public function registrarPostulante(RegisterPostulanteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $nombreCompleto = $data['nombres'] . ' ' . $data['apellidos'];

        try {
            DB::transaction(function () use ($data, $nombreCompleto) {
                $usuario = Usuario::query()->create([
                    'id_rol' => 3,
                    'email' => $data['email'],
                    'password_hash' => Hash::make($data['password']),
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'nombre_completo' => $nombreCompleto,
                    'estado' => 'activo',
                ]);

                Postulante::query()->create([
                    'id_usuario' => $usuario->id_usuario,
                    'numero_documento' => $data['numero_documento'],
                    'tipo_documento' => 'DNI',
                    'puesto_deseado' => ($data['puesto_deseado'] ?? '') !== '' ? $data['puesto_deseado'] : null,
                ]);

                $this->auditService->registrar(
                    'seguridad',
                    'registro_postulante',
                    $nombreCompleto,
                    $data['email'],
                    'Registro de postulante.',
                    'OK',
                    (int) $usuario->id_usuario
                );
            });

            return $this->success(null, 'Cuenta registrada. Ya puedes iniciar sesión.', 201);
        } catch (QueryException $e) {
            if ($this->isDuplicateKeyError($e)) {
                return $this->error('El correo o documento de identificación ya está registrado.', 409);
            }
            Log::error('Error en registro de postulante: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        } catch (Throwable $e) {
            Log::error('Error en registro de postulante: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        }
    }

    /**
     * activacion de reclutador invitado mediante token
     * @unauthenticated
     */
    public function activarCuenta(ActivateAccountRequest $request): JsonResponse
    {
        $data = $request->validated();
        $esConsulta = ($data['consultar'] ?? false) === true;

        try {
            return DB::transaction(function () use ($data, $esConsulta) {
                $ahoraUtc = now('UTC')->format('Y-m-d H:i:s');

                $row = DB::table('usuario as u')
                    ->join('reclutador as r', 'r.id_usuario', '=', 'u.id_usuario')
                    ->join('empresa as e', 'e.id_empresa', '=', 'r.id_empresa')
                    ->where('u.email', $data['email'])
                    ->where('u.id_rol', 2)
                    ->where('u.estado', 'pendiente')
                    ->whereRaw('BINARY u.token_activacion = ?', [$data['token']])
                    ->where('u.token_expira_at', '>', $ahoraUtc)
                    ->where('e.suspendida', 0)
                    ->select([
                        'u.id_usuario',
                        'u.nombre_completo',
                        'u.nombres',
                        'u.apellidos',
                        'e.razon_social',
                    ])
                    ->lockForUpdate()
                    ->first();

                if (!$row) {
                    return $this->error('La invitación es inválida, ha vencido o ya fue utilizada.', 400);
                }

                // las invitaciones antiguas solo guardaban nombre_completo sin separar nombres y apellidos
                $partes = preg_split('/\s+/u', trim((string) ($row->nombre_completo ?? ''))) ?: [];
                $apellidos = $row->apellidos ?? (count($partes) > 1 ? array_pop($partes) : '');
                $nombres = $row->nombres ?? implode(' ', $partes);

                if ($esConsulta) {
                    return $this->success([
                        'nombres' => $nombres,
                        'apellidos' => $apellidos,
                        'empresa' => $row->razon_social,
                    ]);
                }

                if (array_key_exists('nombres', $data) || array_key_exists('apellidos', $data)) {
                    $nombres = $data['nombres'];
                    $apellidos = $data['apellidos'];
                }

                $nombreCompleto = trim($nombres . ' ' . $apellidos);
                if (mb_strlen($nombreCompleto) > 150 || mb_strlen($nombres) > 100 || mb_strlen($apellidos) > 100) {
                    return $this->error('Revisa la longitud de tus nombres y apellidos.', 422);
                }

                $idUsuario = (int) $row->id_usuario;

                DB::table('reclutador')
                    ->where('id_usuario', $idUsuario)
                    ->update(['numero_documento' => $data['numero_documento']]);

                DB::table('usuario')
                    ->where('id_usuario', $idUsuario)
                    ->update([
                        'estado' => 'activo',
                        'nombres' => $nombres,
                        'apellidos' => $apellidos,
                        'nombre_completo' => $nombreCompleto,
                        'password_hash' => Hash::make($data['password']),
                        'token_activacion' => null,
                        'token_expira_at' => null,
                    ]);

                $this->auditService->registrar(
                    'seguridad',
                    'activacion_reclutador',
                    $row->nombre_completo ?: $data['email'],
                    $data['email'],
                    'Activación por invitación.',
                    'OK',
                    $idUsuario
                );

                return $this->success(null, 'Cuenta activada. Ya puedes iniciar sesión.');
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateKeyError($e)) {
                return $this->error('El correo o documento de identificación ya está registrado.', 409);
            }
            Log::error('Error en activacion de cuenta: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        } catch (Throwable $e) {
            Log::error('Error en activacion de cuenta: ' . $e->getMessage());
            return $this->error('No se pudo completar la operación.', 500);
        }
    }

    public function verificarAcceso(Request $request): JsonResponse
    {
        return $this->success($request->attributes->get('auth_context'), 'Acceso autorizado.');
    }

    private function isDuplicateKeyError(QueryException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    private function success(mixed $data = null, string $message = 'Operación exitosa', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }

    private function error(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $status >= 500 ? null : $errors,
            'timestamp' => now()->toIso8601String(),
        ], $status);
    }
}
