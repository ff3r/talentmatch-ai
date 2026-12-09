<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET', 'POST'], function (PDO $pdo, array $sesion, string $metodo, array $input) {
    $app = postulacionAsignada($pdo, $sesion, $input, $metodo === 'POST');
    if ($metodo === 'GET') {
        return postulanteQuery($pdo, 'SELECT id_mensaje, asunto, contenido, estado, fecha_envio
            FROM mensaje_seleccion WHERE id_postulacion = ? AND id_destinatario = ? ORDER BY fecha_creacion DESC, id_mensaje DESC',
            [$app['id_postulacion'], $app['id_usuario']])->fetchAll();
    }
    $asunto = authText($input, 'asunto', 200);
    $contenido = authText($input, 'contenido', 10000);
    postulanteQuery($pdo, "INSERT INTO mensaje_seleccion
        (id_postulacion, id_remitente, id_destinatario, asunto, contenido, estado, fecha_envio)
        VALUES (?, ?, ?, ?, ?, 'enviado', UTC_TIMESTAMP())", [$app['id_postulacion'], $sesion['usuario']['id_usuario'],
        $app['id_usuario'], $asunto, $contenido]);
    return ['id_mensaje'=>(int) $pdo->lastInsertId(), 'estado'=>'enviado'];
});
