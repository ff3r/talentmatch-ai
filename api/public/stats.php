<?php

require_once __DIR__ . '/../helpers/ofertas-postulante.php';

setApiHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido.', 405);
}

try {
    $pdo = Database::getConnection();
    $stats = $pdo->query("SELECT
        (SELECT COUNT(*) FROM empresa WHERE estado_verificacion = 'verificada' AND suspendida = 0) AS empresas_verificadas,
        (SELECT COUNT(*) FROM oferta_laboral AS o
            INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
            WHERE " . OFERTA_DISPONIBLE . ") AS ofertas_activas,
        (SELECT COUNT(*) FROM postulante) AS postulantes_registrados,
        (SELECT COUNT(*) FROM evaluacion_ia) AS evaluaciones_registradas")->fetch();
    jsonSuccess(array_map('intval', $stats));
} catch (Throwable $e) {
    error_log('Indicadores públicos: ' . $e->getMessage());
    jsonError('No se pudieron consultar los indicadores.', 500);
}
