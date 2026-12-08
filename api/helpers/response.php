<?php

function setApiHeaders(): void
{
    ini_set('display_errors', '0');
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonSuccess($data = null, string $message = 'Operación exitosa', int $code = 200): void
{
    sendJson([
        'success' => true,
        'message' => $message,
        'data' => $data,
    ], $code);
}

function jsonError(string $message = 'Error en la solicitud', int $code = 400, $errors = null): void
{
    sendJson([
        'success' => false,
        'message' => $message,
        'errors' => $code >= 500 ? null : $errors,
    ], $code);
}

function sendJson(array $body, int $code): void
{
    setApiHeaders();
    http_response_code($code);
    $body['timestamp'] = date('c');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return $_POST;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}
