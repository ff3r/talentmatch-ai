<?php

require_once __DIR__ . '/../helpers/auth-input.php';

$input = authInput();
$email = authEmail($input);
$password = newPassword($input);
$dni = authDni($input);
$nombres = authText($input, 'nombres', 100);
$apellidos = authText($input, 'apellidos', 100);
$nombre = $nombres . ' ' . $apellidos;
$puesto = authText($input, 'puesto_deseado', 150, false);
if (mb_strlen($nombre) > 150) {
    jsonError('El nombre completo debe tener como máximo 150 caracteres.', 422);
}

try {
    $pdo = Database::getConnection();
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO usuario (id_rol, email, password_hash, nombres, apellidos, nombre_completo, estado)
        VALUES (3, :email, :hash, :nombres, :apellidos, :nombre, 'activo')
    ");
    $stmt->execute(['email' => $email, 'hash' => $hash, 'nombres' => $nombres, 'apellidos' => $apellidos, 'nombre' => $nombre]);
    $id = (int) $pdo->lastInsertId();
    $stmt = $pdo->prepare("
        INSERT INTO postulante (id_usuario, numero_documento, puesto_deseado)
        VALUES (:id, :dni, :puesto)
    ");
    $stmt->execute(['id' => $id, 'dni' => $dni, 'puesto' => $puesto ?: null]);
    registrarAuditoria($pdo, 'seguridad', 'registro_postulante', $nombre, $email, 'Registro de postulante.', 'OK', $id);
    $pdo->commit();
    jsonSuccess(null, 'Cuenta registrada. Ya puedes iniciar sesión.', 201);
} catch (Throwable $error) {
    authFailure($error, $pdo ?? null);
}
