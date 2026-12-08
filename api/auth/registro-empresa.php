<?php

require_once __DIR__ . '/../helpers/auth-input.php';

$input = authInput();
$email = authEmail($input);
$password = newPassword($input);
$razon = authText($input, 'razon_social', 150);
$sede = authText($input, 'ubicacion_sede', 150);
$sector = authText($input, 'sector_industrial', 100, false);
$ruc = authText($input, 'ruc', 11);
if (!preg_match('/^[0-9]{11}$/D', $ruc)) {
    jsonError('El RUC debe tener 11 dígitos.', 422);
}

try {
    $pdo = Database::getConnection();
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO usuario (id_rol, email, password_hash, nombre_completo, estado)
        VALUES (1, :email, :hash, :razon, 'activo')
    ");
    $stmt->execute(['email' => $email, 'hash' => $hash, 'razon' => $razon]);
    $id = (int) $pdo->lastInsertId();
    $stmt = $pdo->prepare("
        INSERT INTO empresa (id_usuario, ruc, razon_social, sector_industrial, ubicacion_sede, estado_verificacion)
        VALUES (:id, :ruc, :razon, :sector, :sede, 'pendiente')
    ");
    $stmt->execute(['id' => $id, 'ruc' => $ruc, 'razon' => $razon, 'sector' => $sector ?: null, 'sede' => $sede]);
    registrarAuditoria($pdo, 'seguridad', 'registro_empresa', $razon, $email, 'Registro de empresa.', 'OK', $id);
    $pdo->commit();
    jsonSuccess(null, 'Empresa registrada. Ya puedes iniciar sesión.', 201);
} catch (Throwable $error) {
    authFailure($error, $pdo ?? null);
}
