<?php

require_once __DIR__ . '/auth-input.php';

function empresaInt(mixed $value, int $min = 1): int
{
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 2147483647]]);
    if ($number === false || is_bool($value)) {
        jsonError('Revisa los valores numéricos.', 422);
    }
    return $number;
}

function empresaQuery(PDO $pdo, string $sql, array $params): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function empresaError(Throwable $error, ?PDO $pdo): void
{
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Módulo Empresa: ' . $error->getMessage());
    jsonError('No se pudo completar la operación.', 500);
}
