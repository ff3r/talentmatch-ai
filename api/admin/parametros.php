<?php
// endpoint de parametros globales del sistema con aplicacion inmediata y auditoria

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/audit.php';

require_once __DIR__ . '/../helpers/csrf.php';

$session = requireRole(['administrador']);
requireCsrf();

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $rows = $pdo->query("SELECT clave, valor, descripcion, updated_at, updated_by FROM parametro_sistema")->fetchAll();
        $params = [];
        $ultimaActualizacion = null;

        foreach ($rows as $row) {
            $params[$row['clave']] = $row['valor'];
            if ($ultimaActualizacion === null || $row['updated_at'] > $ultimaActualizacion) {
                $ultimaActualizacion = $row['updated_at'];
            }
        }

        $histStmt = $pdo->query("
            SELECT id_evento, accion, actor_nombre, entidad_objetivo, detalle, ip_origen, resultado, created_at
            FROM auditoria_evento
            WHERE categoria = 'parametro'
            ORDER BY id_evento DESC
            LIMIT 20
        ");
        $historial = $histStmt->fetchAll();

        jsonSuccess([
            'parametros'           => $params,
            'ultima_actualizacion' => $ultimaActualizacion,
            'historial'            => $historial
        ], 'Parámetros del sistema obtenidos');
    }

    if ($method === 'PUT' || $method === 'POST') {
        $input = getJsonInput();
        $parametros = is_array($input['parametros'] ?? null) ? $input['parametros'] : [];
        $motivo = trim($input['motivo'] ?? '');
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];
        $actorEmail = $session['usuario']['email'];

        if ($motivo === '') {
            jsonError('El motivo del cambio es obligatorio para la auditoría', 400);
        }

        // validar suma exacta de ponderaciones
        $sumaPesos = (int)($parametros['peso_experiencia'] ?? 0)
            + (int)($parametros['peso_tecnologias'] ?? 0)
            + (int)($parametros['peso_formacion'] ?? 0)
            + (int)($parametros['peso_competencias'] ?? 0)
            + (int)($parametros['peso_idiomas'] ?? 0);

        if ($sumaPesos !== 100) {
            jsonError("La suma de ponderaciones debe ser exactamente 100% (actual: {$sumaPesos}%)", 400);
        }

        $algunFormato = !empty($parametros['formato_pdf'])
            || !empty($parametros['formato_docx'])
            || !empty($parametros['formato_doc']);

        if (!$algunFormato) {
            jsonError('Debe mantener al menos un formato de CV habilitado', 400);
        }

        $clavesPermitidas = [
            'umbral_matching',
            'peso_experiencia',
            'peso_tecnologias',
            'peso_formacion',
            'peso_competencias',
            'peso_idiomas',
            'analisis_semantico',
            'formato_pdf',
            'formato_docx',
            'formato_doc',
            'max_file_size_mb',
            'ocr_parser_cv',
            'limite_ofertas_empresa',
            'dias_expiracion_oferta',
            'session_timeout_min',
            'max_intentos_login',
            'registrar_alertas_seguridad'
        ];

        // leer valores actuales para resumen de cambios
        $actuales = [];
        foreach ($pdo->query("SELECT clave, valor FROM parametro_sistema")->fetchAll() as $r) {
            $actuales[$r['clave']] = $r['valor'];
        }

        $pdo->beginTransaction();

        $upsert = $pdo->prepare("
            INSERT INTO parametro_sistema (clave, valor, updated_at, updated_by)
            VALUES (:clave, :valor, CURRENT_TIMESTAMP, :by)
            ON DUPLICATE KEY UPDATE
                valor = VALUES(valor),
                updated_at = CURRENT_TIMESTAMP,
                updated_by = VALUES(updated_by)
        ");

        $cambios = [];
        foreach ($clavesPermitidas as $clave) {
            if (!array_key_exists($clave, $parametros)) {
                continue;
            }
            $valorStr = is_bool($parametros[$clave])
                ? ($parametros[$clave] ? '1' : '0')
                : trim((string)$parametros[$clave]);

            $upsert->execute([
                ':clave' => $clave,
                ':valor' => $valorStr,
                ':by'    => $actorEmail
            ]);

            if (!isset($actuales[$clave]) || $actuales[$clave] !== $valorStr) {
                $anterior = $actuales[$clave] ?? '-';
                $cambios[] = "{$clave}: {$anterior} -> {$valorStr}";
            }
        }

        $resumenCambios = count($cambios) > 0 ? implode('; ', array_slice($cambios, 0, 5)) : 'Confirmación sin variación numérica';
        $detalleAuditoria = "Motivo: {$motivo} | Cambios: {$resumenCambios}";

        registrarAuditoria($pdo, 'parametro', 'Parámetros Aplicados', $actorNombre, 'parametro_sistema', $detalleAuditoria, 'OK', $session['usuario']['id_usuario']);

        $pdo->commit();

        jsonSuccess([
            'cambios_aplicados' => count($cambios),
            'resumen'           => $resumenCambios
        ], 'Parámetros aplicados inmediatamente en el sistema');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError('Error al guardar parámetros del sistema', 500, ['internal' => $e->getMessage()]);
}
