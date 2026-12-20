<?php

namespace App\Services;

use App\Models\AuditoriaEvento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditService
{
    public function obtenerIpCliente(): string
    {
        return request()?->ip() ?: '127.0.0.1';
    }

    public function registrar(
        string $categoria,
        string $accion,
        string $actorNombre,
        ?string $entidadObjetivo,
        string $detalle,
        string $resultado = 'OK',
        ?int $idUsuarioActor = null
    ): void {
        try {
            AuditoriaEvento::query()->create([
                'categoria' => $categoria,
                'accion' => $accion,
                'id_usuario_actor' => $idUsuarioActor,
                'actor_nombre' => $actorNombre,
                'entidad_objetivo' => $entidadObjetivo,
                'detalle' => $detalle,
                'ip_origen' => $this->obtenerIpCliente(),
                'resultado' => $resultado,
            ]);
        } catch (Throwable $e) {
            // eventos de seguridad o transacciones activas deben fallar de forma visible
            if ($categoria === 'seguridad' || DB::transactionLevel() > 0) {
                throw $e;
            }
            Log::warning('Error al registrar auditoria: ' . $e->getMessage());
        }
    }
}
