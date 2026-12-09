<?php
// endpoint de parametros globales del sistema con aplicacion inmediata y auditoria

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/audit.php';

require_once __DIR__ . '/../helpers/auth-input.php';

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

        $histStmt = $pdo->query('SELECT h.clave, h.valor_anterior, h.valor_nuevo, h.motivo, h.fecha_cambio,
                h.id_usuario_actor, COALESCE(u.nombre_completo, u.email) AS actor_nombre
            FROM parametro_historial AS h INNER JOIN usuario AS u ON u.id_usuario = h.id_usuario_actor
            ORDER BY h.id_parametro_historial DESC LIMIT 50');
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
        $motivo = authText($input, 'motivo', 2000);
        $actor = $session['usuario'];
        $pesos = ['peso_experiencia', 'peso_tecnologias', 'peso_formacion', 'peso_competencias', 'peso_idiomas'];
        $rangos = array_fill_keys($pesos, [0, 100]) + [
            'umbral_matching' => [0, 100], 'formato_pdf' => [0, 1], 'max_file_size_mb' => [2, 50],
            'limite_ofertas_empresa' => [1, 100], 'dias_expiracion_oferta' => [7, 120],
            'session_timeout_min' => [15, 480], 'max_intentos_login' => [3, 10],
        ];
        if (!$parametros) {
            jsonError('Indica los parámetros a actualizar.', 400);
        }
        foreach ($parametros as $clave => &$valor) {
            if (!isset($rangos[$clave])) {
                jsonError('Parámetro no disponible.', 422);
            }
            if ($clave === 'formato_pdf' && is_bool($valor)) {
                $valor = (int) $valor;
            }
            [$minimo, $maximo] = $rangos[$clave];
            if ((!is_int($valor) && !is_string($valor)) || filter_var($valor, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => $minimo, 'max_range' => $maximo]]) === false) {
                jsonError('Valor fuera de rango para ' . $clave . '.', 422);
            }
            $valor = (string) (int) $valor;
        }
        unset($valor);
        $pdo->beginTransaction();
        $actuales = $pdo->query('SELECT clave, valor FROM parametro_sistema ORDER BY clave FOR UPDATE')->fetchAll(PDO::FETCH_KEY_PAIR);
        if (array_intersect(array_keys($parametros), $pesos)
            && array_sum(array_intersect_key($parametros + $actuales, array_flip($pesos))) !== 100) {
            jsonError('La suma de ponderaciones debe ser exactamente 100%.', 422);
        }

        $upsert = $pdo->prepare("
            INSERT INTO parametro_sistema (clave, valor, updated_at, updated_by)
            VALUES (:clave, :valor, UTC_TIMESTAMP(), :by)
            ON DUPLICATE KEY UPDATE
                valor = VALUES(valor),
                updated_at = UTC_TIMESTAMP(),
                updated_by = VALUES(updated_by)
        ");

        $historial = $pdo->prepare('INSERT INTO parametro_historial
            (clave, valor_anterior, valor_nuevo, motivo, id_usuario_actor, fecha_cambio)
            VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())');
        $cambios = [];
        foreach ($parametros as $clave => $valor) {
            $anterior = $actuales[$clave] ?? null;
            if ($anterior === $valor) {
                continue;
            }
            $upsert->execute(['clave' => $clave, 'valor' => $valor, 'by' => $actor['email']]);
            $historial->execute([$clave, $anterior, $valor, $motivo, $actor['id_usuario']]);
            $cambios[] = $clave;
        }
        if (array_intersect($cambios, [...$pesos, 'umbral_matching'])) {
            $pdo->exec('UPDATE coincidencia SET requiere_recalculo = 1');
        }
        $resumenCambios = implode(', ', $cambios);
        if ($cambios) {
            registrarAuditoria($pdo, 'parametro', 'Parámetros aplicados', $actor['nombre_completo'] ?? $actor['email'],
                'parametro_sistema', $motivo . ' | Campos: ' . $resumenCambios, 'OK', $actor['id_usuario']);
        }

        $pdo->commit();

        jsonSuccess([
            'cambios_aplicados' => count($cambios),
            'resumen'           => $resumenCambios
        ], 'Parámetros aplicados inmediatamente en el sistema');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Administración: ' . $e->getMessage());
    jsonError('Error al guardar parámetros del sistema', 500);
}
