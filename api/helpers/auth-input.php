<?php

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/audit.php';

function authInput(): array
{
    setApiHeaders();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonError('Método no permitido.', 405);
    }
    $media = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($media !== 'application/json') {
        jsonError('Se requiere una solicitud JSON.', 415);
    }
    return getJsonInput();
}

function authText(array $input, string $key, int $max, bool $required = true): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || mb_strlen(trim($value)) > $max || ($required && trim($value) === '')) {
        jsonError('Revisa el campo ' . str_replace('_', ' ', $key) . '.', 422);
    }
    return trim($value);
}

function authEmail(array $input): string
{
    $email = strtolower(authText($input, 'email', 150));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Ingresa un correo válido.', 422);
    }
    return $email;
}

function newPassword(array $input): string
{
    $password = $input['password'] ?? null;
    if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72
        || str_contains($password, "\0") || !preg_match('/\p{L}/u', $password) || !preg_match('/[0-9]/', $password)) {
        jsonError('Usa al menos 8 caracteres con letras y números, hasta 72 bytes.', 422);
    }
    return $password;
}

function authDni(array $input): string
{
    $dni = authText($input, 'numero_documento', 8);
    if (!preg_match('/^[0-9]{8}$/D', $dni)) {
        jsonError('El DNI debe tener 8 dígitos.', 422);
    }
    return $dni;
}

function authFailure(Throwable $error, ?PDO $pdo = null): void
{
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
        jsonError('El correo o documento de identificación ya está registrado.', 409);
    }
    error_log('Autenticación: ' . $error->getMessage());
    jsonError('No se pudo completar la operación.', 500);
}
