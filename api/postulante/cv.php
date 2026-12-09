<?php

require_once __DIR__ . '/../helpers/postulante.php';
require_once __DIR__ . '/../helpers/cv.php';

$id = requireRole(['postulante'])['perfil']['id_postulante'];
requireCsrf();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();
    if ($method === 'GET') {
        jsonSuccess(cvVersions($pdo, $id));
    }
    if ($method !== 'POST') {
        jsonError('Método no permitido.', 405);
    }
    $settings = $pdo->query("
        SELECT clave, valor FROM parametro_sistema WHERE clave IN ('formato_pdf', 'max_file_size_mb')
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (($settings['formato_pdf'] ?? '') !== '1') {
        jsonError('La carga de PDF está deshabilitada.', 403);
    }
    $max = filter_var($settings['max_file_size_mb'] ?? null, FILTER_VALIDATE_FLOAT);
    if (!$max || $max < 0) {
        jsonError('La carga de CV no está disponible.', 503);
    }
    $file = $_FILES['cv'] ?? [];
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
        || !is_string($file['name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        jsonError('Selecciona un PDF que no supere el límite de carga.', 400);
    }
    $size = filesize($file['tmp_name']);
    if (!$size || $size > $max * 1048576) {
        jsonError('El archivo supera el tamaño permitido o está vacío.', 400);
    }
    $original = basename(str_replace('\\', '/', $file['name']));
    if (strtolower(pathinfo($original, PATHINFO_EXTENSION)) !== 'pdf'
        || (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf'
        || file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-') {
        jsonError('El archivo debe ser un PDF válido.', 400);
    }
    $original = preg_replace('/[\p{Cc}\p{Cf}]/u', '', $original) ?: 'curriculum.pdf';
    if (mb_strlen($original) > 255) {
        $original = mb_substr(pathinfo($original, PATHINFO_FILENAME), 0, 251) . '.pdf';
    }

    $filename = bin2hex(random_bytes(16)) . '.pdf';
    $destination = cvDirectory() . '/' . $filename;
    $pdo->beginTransaction();
    bloquearPostulante($pdo, $id);
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('No se pudo guardar el PDF privado.');
    }
    $saved = $destination;
    postulanteQuery($pdo, 'UPDATE curriculum SET es_actual = 0 WHERE id_postulante = ? AND es_actual = 1', [$id]);
    postulanteQuery($pdo, "
        INSERT INTO curriculum (id_postulante, nombre_archivo, ruta_archivo, tipo_mime, tamano_bytes, es_actual)
        VALUES (?, ?, ?, 'application/pdf', ?, 1)
    ", [$id, $original, 'storage/cv/' . $filename, $size]);
    $cv = (int) $pdo->lastInsertId();
    marcarCoincidenciasPostulante($pdo, $id);
    $metrics = getProfileMetrics($pdo, $id);
    $pdo->commit();
    unset($saved);
    jsonSuccess(['id_curriculum' => $cv] + $metrics, 'CV cargado.', 201);
} catch (Throwable $error) {
    if (isset($saved) && is_file($saved)) {
        unlink($saved);
    }
    postulanteError($error, $pdo ?? null);
}
