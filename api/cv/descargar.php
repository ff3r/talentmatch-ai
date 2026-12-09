<?php

require_once __DIR__ . '/../helpers/postulante.php';
require_once __DIR__ . '/../helpers/cv.php';

$session = requireRole(['postulante', 'empresa', 'reclutador']);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido.', 405);
}

try {
    $id = postulanteId($_GET['id'] ?? null);
    $pdo = Database::getConnection();
    $profile = $session['perfil'];
    $role = $session['usuario']['rol'];
    $cv = postulanteQuery($pdo, "
        SELECT id_postulante, nombre_archivo, ruta_archivo
        FROM curriculum WHERE id_curriculum = ?
    ", [$id])->fetch();
    if (!$cv) {
        jsonError('CV no disponible.', 404);
    }
    if ($role === 'postulante') {
        $allowed = $cv['id_postulante'] === $profile['id_postulante'];
    } else {
        $sql = "
            SELECT p.id_postulacion
            FROM postulacion AS p
            INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
            WHERE p.id_curriculum = ? AND o.id_empresa = ?
        ";
        $params = [$id, $profile['id_empresa']];
        if ($role === 'reclutador') {
            $sql .= ' AND EXISTS (
                SELECT a.id_reclutador FROM oferta_reclutador AS a
                WHERE a.id_oferta_laboral = o.id_oferta_laboral AND a.id_reclutador = ?
            )';
            $params[] = $profile['id_reclutador'];
        }
        $allowed = (bool) postulanteQuery($pdo, $sql . ' LIMIT 1', $params)->fetchColumn();
    }
    if (!$allowed) {
        jsonError('No tienes permiso para descargar este CV.', 403);
    }
    $file = cvFile($cv['ruta_archivo']);
    if (!$file) {
        jsonError('El archivo no está disponible.', 404);
    }
    session_write_close();
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($file));
    header("Content-Disposition: attachment; filename=\"curriculum.pdf\"; filename*=UTF-8''" . rawurlencode($cv['nombre_archivo']));
    readfile($file);
} catch (Throwable $error) {
    postulanteError($error);
}
