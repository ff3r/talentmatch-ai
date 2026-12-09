<?php

require_once __DIR__ . '/auth-input.php';
require_once __DIR__ . '/profile-metrics.php';

function postulanteQuery(PDO $pdo, string $sql, array $args): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}

function postulanteId(mixed $value): int
{
    if ((!is_int($value) && !is_string($value)) || !filter_var($value, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 2147483647]])) {
        jsonError('El identificador no es válido.', 422);
    }
    return (int) $value;
}

function postulanteError(Throwable $error, ?PDO $pdo = null): void
{
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Módulo Postulante: ' . $error->getMessage());
    jsonError('No se pudo completar la operación.', 500);
}

function bloquearPostulante(PDO $pdo, int $id): void
{
    if (!postulanteQuery($pdo, 'SELECT id_postulante FROM postulante WHERE id_postulante = ? FOR UPDATE', [$id])->fetchColumn()) {
        jsonError('Perfil no encontrado.', 404);
    }
}

function marcarCoincidenciasPostulante(PDO $pdo, int $id): void
{
    postulanteQuery($pdo, 'UPDATE coincidencia SET requiere_recalculo = 1 WHERE id_postulante = ?', [$id]);
}

function postulanteMonto(array $input, string $key): ?string
{
    $value = $input[$key] ?? '';
    if ($value === '') {
        return null;
    }
    if ((!is_string($value) && !is_int($value) && !is_float($value))
        || !preg_match('/^[0-9]{1,10}(\.[0-9]{1,2})?$/D', (string) $value)) {
        jsonError('Ingresa un importe válido.', 422);
    }
    return (string) $value;
}

function postulanteMoneda(array $input, string $key, ?string $monto): ?string
{
    $moneda = strtoupper(authText($input, $key, 3, $monto !== null));
    if ($moneda !== '' && !preg_match('/^[A-Z]{3}$/D', $moneda)) {
        jsonError('Ingresa un código de moneda de tres letras.', 422);
    }
    return $monto === null ? null : $moneda;
}

function postulanteUrl(array $input, string $key, int $max = 255): ?string
{
    $url = authText($input, $key, $max, false);
    if ($url === '') {
        return null;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        jsonError('Ingresa una URL HTTP o HTTPS válida.', 422);
    }
    return $url;
}
