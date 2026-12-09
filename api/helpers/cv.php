<?php

function cvDirectory(): string
{
    return dirname(__DIR__, 2) . '/storage/cv';
}

function cvFile(string $stored): ?string
{
    if (!preg_match('~\A(?:storage/cv/)?([a-z0-9_-]{1,128}\.pdf)\z~i', $stored, $match)) {
        return null;
    }
    $directory = realpath(cvDirectory());
    $candidate = cvDirectory() . '/' . $match[1];
    $resolved = realpath($candidate);
    if (!$directory || !$resolved || dirname($resolved) !== $directory || is_link($candidate) || !is_file($resolved) || !is_readable($resolved)) {
        return null;
    }
    return $resolved;
}

function cvVersions(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare("
        SELECT id_curriculum, nombre_archivo, tamano_bytes, fecha_carga, es_actual, ruta_archivo
        FROM curriculum
        WHERE id_postulante = ?
        ORDER BY es_actual DESC, fecha_carga DESC, id_curriculum DESC
    ");
    $stmt->execute([$id]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['disponible'] = cvFile($row['ruta_archivo']) !== null;
        unset($row['ruta_archivo']);
    }
    return $rows;
}
