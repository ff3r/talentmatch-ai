<?php

require_once __DIR__ . '/../helpers/csrf.php';

setApiHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido.', 405);
}
$session = requireAuth();
jsonSuccess($session + ['csrf_token' => getCsrfToken()]);
