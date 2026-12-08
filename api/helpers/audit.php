<?php
// helper para registrar eventos de auditoria sin interrumpir el flujo principal

function obtenerIpCliente(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $partes = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($partes[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function registrarAuditoria(
    PDO $pdo,
    string $categoria,
    string $accion,
    string $actorNombre,
    ?string $entidadObjetivo,
    string $detalle,
    string $resultado = 'OK',
    ?int $idUsuarioActor = null
): void {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO auditoria_evento (
                categoria,
                accion,
                id_usuario_actor,
                actor_nombre,
                entidad_objetivo,
                detalle,
                ip_origen,
                resultado
            ) VALUES (
                :categoria,
                :accion,
                :id_actor,
                :actor_nombre,
                :entidad,
                :detalle,
                :ip,
                :resultado
            )
        ");
        $stmt->execute([
            ':categoria'    => $categoria,
            ':accion'       => $accion,
            ':id_actor'     => $idUsuarioActor,
            ':actor_nombre' => $actorNombre,
            ':entidad'      => $entidadObjetivo,
            ':detalle'      => $detalle,
            ':ip'           => obtenerIpCliente(),
            ':resultado'    => $resultado
        ]);
    } catch (Throwable $e) {
        // si falla el log no debe bloquear la operacion principal
    }
}
