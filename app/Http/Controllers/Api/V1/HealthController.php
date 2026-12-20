<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ParametroSistema;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * @group Sistema y Catalogos Publicos
 */
class HealthController extends Controller
{
    /**
     * estado general del sistema y conexion mysql
     * @unauthenticated
     */
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            $database = DB::connection()->getDatabaseName();
            $rows = DB::select(
                'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME',
                [$database]
            );
            $tablas = array_map(static fn ($row) => $row->TABLE_NAME, $rows);

            $estrategiaDefault = ParametroSistema::query()
                ->where('clave', 'estrategia_matching_default')
                ->value('valor');

            return response()->json([
                'success' => true,
                'message' => 'Servicio operativo',
                'data' => [
                    'status' => 'ok',
                    'app' => config('app.name'),
                    'environment' => config('app.env'),
                    'laravel_version' => app()->version(),
                    'php_version' => PHP_VERSION,
                    'database' => $database,
                    'bd_conectada' => true,
                    'tablas_operativas' => count($tablas),
                    'estrategia_matching_default' => $estrategiaDefault,
                ],
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo verificar la conexion con la base de datos.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 503);
        }
    }
}
