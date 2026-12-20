<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * @group Sistema y Catalogos Publicos
 */
class PublicStatsController extends Controller
{
    /**
     * indicadores reales de la plataforma para la landing publica
     * @unauthenticated
     */
    public function __invoke(): JsonResponse
    {
        // indicadores calculados directamente sobre mysql sin cifras estaticas
        $stats = DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM empresa WHERE estado_verificacion = 'verificada' AND suspendida = 0) AS empresas_verificadas,
                (SELECT COUNT(*) FROM oferta_laboral AS o
                    INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
                    WHERE o.estado = 'activa' AND e.suspendida = 0
                      AND (o.fecha_vencimiento IS NULL OR o.fecha_vencimiento > UTC_TIMESTAMP())) AS ofertas_activas,
                (SELECT COUNT(*) FROM postulante) AS postulantes_registrados,
                (SELECT COUNT(*) FROM evaluacion_ia) AS evaluaciones_registradas
        ");

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => [
                'empresas_verificadas' => (int) ($stats->empresas_verificadas ?? 0),
                'ofertas_activas' => (int) ($stats->ofertas_activas ?? 0),
                'postulantes_registrados' => (int) ($stats->postulantes_registrados ?? 0),
                'evaluaciones_registradas' => (int) ($stats->evaluaciones_registradas ?? 0),
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
