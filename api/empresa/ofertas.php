<?php

require_once __DIR__ . '/../helpers/empresa.php';

$session = requireRole(['empresa']);
requireCsrf();
$empresa = $session['perfil']['id_empresa'];
$actor = $session['usuario']['id_usuario'];
$method = $_SERVER['REQUEST_METHOD'];

function ofertaCatalogo(PDO $pdo, mixed $value, array $categorias, int $actor, ?int $actual = null): ?int
{
    if ($value === null || $value === '') {
        return null;
    }
    if (is_array($value) && count($categorias) === 1) {
        $nombre = authText($value, 'nombre', 150);
        $categoria = $categorias[0];
        $stmt = empresaQuery($pdo, "
            INSERT INTO catalogo_item (categoria, codigo, nombre, origen, estado, id_usuario_creador)
            VALUES (?, ?, ?, 'usuario', 'pendiente_revision', ?)
            ON DUPLICATE KEY UPDATE id_catalogo_item = LAST_INSERT_ID(id_catalogo_item)
        ", [$categoria, 'USR-' . bin2hex(random_bytes(10)), $nombre, $actor]);
        $value = (int) $pdo->lastInsertId();
    }
    $id = empresaInt($value);
    $item = empresaQuery($pdo, '
        SELECT categoria, estado, id_usuario_creador FROM catalogo_item WHERE id_catalogo_item = ?
    ', [$id])->fetch();
    if (!$item || !in_array($item['categoria'], $categorias, true)
        || ($item['estado'] !== 'activo' && $id !== $actual
            && !($item['estado'] === 'pendiente_revision' && $item['id_usuario_creador'] === $actor))) {
        jsonError('Selecciona un elemento válido del catálogo.', 422);
    }
    return $id;
}

function ofertaLectura(PDO $pdo, int $empresa, ?int $id): array
{
    $sql = "
        SELECT o.id_oferta_laboral, o.codigo_oferta, o.titulo_puesto, o.id_area, a.nombre AS area,
            o.id_nivel_formacion, f.nombre AS formacion, o.descripcion, o.funciones, o.modalidad, o.ubicacion,
            o.anos_experiencia_minima, o.anos_experiencia_maxima, o.salario_minimo, o.salario_maximo,
            o.moneda_salario, o.salario_visible, o.beneficios, o.estado, o.fecha_creacion, o.fecha_publicacion,
            o.fecha_vencimiento,
            (SELECT COUNT(*) FROM postulacion AS p WHERE p.id_oferta_laboral = o.id_oferta_laboral) AS postulaciones,
            (SELECT COUNT(*) FROM postulacion AS p WHERE p.id_oferta_laboral = o.id_oferta_laboral AND p.estado = 'en_revision') AS en_revision,
            (SELECT COUNT(*) FROM postulacion AS p WHERE p.id_oferta_laboral = o.id_oferta_laboral AND p.estado = 'preseleccionado') AS preseleccionados
        FROM oferta_laboral AS o
        LEFT JOIN catalogo_item AS a ON a.id_catalogo_item = o.id_area
        LEFT JOIN catalogo_item AS f ON f.id_catalogo_item = o.id_nivel_formacion
        WHERE o.id_empresa = ?
    ";
    if ($id === null) {
        return empresaQuery($pdo, $sql . ' ORDER BY o.fecha_creacion DESC, o.id_oferta_laboral DESC', [$empresa])->fetchAll();
    }
    $oferta = empresaQuery($pdo, $sql . ' AND o.id_oferta_laboral = ?', [$empresa, $id])->fetch();
    if (!$oferta) {
        jsonError('Oferta no encontrada.', 404);
    }
    $oferta['requisitos'] = empresaQuery($pdo, "
        SELECT r.id_catalogo_item, r.obligatorio, r.nivel_requerido, c.nombre, c.categoria
        FROM requisito_oferta AS r
        INNER JOIN catalogo_item AS c ON c.id_catalogo_item = r.id_catalogo_item
        WHERE r.id_oferta_laboral = ? ORDER BY r.id_catalogo_item
    ", [$id])->fetchAll();
    $oferta['reclutadores'] = empresaQuery($pdo, "
        SELECT a.id_reclutador, u.nombre_completo, u.estado
        FROM oferta_reclutador AS a
        INNER JOIN reclutador AS r ON r.id_reclutador = a.id_reclutador
        INNER JOIN usuario AS u ON u.id_usuario = r.id_usuario
        WHERE a.id_oferta_laboral = ? ORDER BY u.nombre_completo
    ", [$id])->fetchAll();
    $oferta['candidatos'] = empresaQuery($pdo, "
        SELECT p.id_postulacion, p.estado, p.fecha_postulacion, u.nombre_completo, c.titular_profesional
        FROM postulacion AS p
        INNER JOIN postulante AS c ON c.id_postulante = p.id_postulante
        INNER JOIN usuario AS u ON u.id_usuario = c.id_usuario
        WHERE p.id_oferta_laboral = ?
        ORDER BY p.fecha_postulacion DESC, p.id_postulacion DESC
    ", [$id])->fetchAll();
    return $oferta;
}

try {
    $pdo = Database::getConnection();
    if ($method === 'GET') {
        jsonSuccess(ofertaLectura($pdo, $empresa, isset($_GET['id']) ? empresaInt($_GET['id']) : null));
    }
    if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        jsonError('Método no permitido.', 405);
    }
    $in = getJsonInput();
    $crear = $method === 'POST';
    $id = $crear ? null : empresaInt($_GET['id'] ?? $in['id_oferta_laboral'] ?? null);
    $pdo->beginTransaction();
    // el bloqueo de la empresa serializa la comprobacion del cupo
    $cuenta = empresaQuery($pdo, 'SELECT estado_verificacion, suspendida FROM empresa WHERE id_empresa = ? FOR UPDATE', [$empresa])->fetch();
    if ((int) $cuenta['suspendida'] !== 0) {
        jsonError('La empresa está suspendida.', 403);
    }
    $anterior = $crear ? [] : ofertaLectura($pdo, $empresa, $id);
    $estado = $in['estado'] ?? $anterior['estado'] ?? 'borrador';
    $transiciones = [
        'borrador' => ['activa', 'en_revision', 'cerrada'],
        'en_revision' => ['activa', 'borrador', 'cerrada'],
        'activa' => ['pausada', 'cerrada'],
        'pausada' => ['activa', 'cerrada'],
        'cerrada' => [],
    ];
    $previo = $anterior['estado'] ?? null;
    if (!is_string($estado) || !isset($transiciones[$estado])
        || ($crear && !in_array($estado, ['borrador', 'activa'], true))
        || (!$crear && $estado !== $previo && !in_array($estado, $transiciones[$previo], true))) {
        jsonError('Cambio de estado no permitido.', 409);
    }
    $param = $pdo->query("
        SELECT clave, valor FROM parametro_sistema
        WHERE clave IN ('limite_ofertas_empresa', 'dias_expiracion_oferta')
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($crear && (int) empresaQuery($pdo, "
        SELECT COUNT(*) FROM oferta_laboral WHERE id_empresa = ? AND estado <> 'cerrada'
    ", [$empresa])->fetchColumn() >= max(0, (int) ($param['limite_ofertas_empresa'] ?? 10))) {
        jsonError('La empresa alcanzó su límite de ofertas abiertas.', 409);
    }
    $publicar = $estado === 'activa' && $previo !== 'activa';
    if ($publicar && $cuenta['estado_verificacion'] !== 'verificada') {
        jsonError('La empresa debe estar verificada para publicar.', 403);
    }

    $fields = ['titulo_puesto' => 150, 'descripcion' => 15000, 'funciones' => 15000, 'ubicacion' => 150,
        'beneficios' => 15000, 'modalidad' => 15, 'moneda_salario' => 3, 'fecha_vencimiento' => 19];
    $values = [];
    foreach ($fields as $key => $size) {
        $values[$key] = array_key_exists($key, $in) || ($crear && $key === 'titulo_puesto')
            ? (authText($in, $key, $size, $key === 'titulo_puesto') ?: null)
            : ($anterior[$key] ?? null);
    }
    foreach (['anos_experiencia_minima', 'anos_experiencia_maxima'] as $key) {
        $value = array_key_exists($key, $in) ? $in[$key] : ($anterior[$key] ?? null);
        $values[$key] = $value === '' || $value === null ? null : empresaInt($value, 0);
    }
    foreach (['salario_minimo', 'salario_maximo'] as $key) {
        $value = array_key_exists($key, $in) ? $in[$key] : ($anterior[$key] ?? null);
        if ($value !== '' && $value !== null && (!is_scalar($value) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', (string) $value))) {
            jsonError('Revisa el importe salarial.', 422);
        }
        $values[$key] = $value === '' ? null : $value;
    }
    foreach (['id_area' => 'area', 'id_nivel_formacion' => 'formacion'] as $key => $category) {
        $current = $anterior[$key] ?? null;
        $values[$key] = array_key_exists($key, $in) ? ofertaCatalogo($pdo, $in[$key], [$category], $actor, $current) : $current;
    }
    $values['salario_visible'] = isset($in['salario_visible']) ? empresaInt($in['salario_visible'], 0) : ($anterior['salario_visible'] ?? 0);
    if (!in_array($values['modalidad'], [null, 'Remoto', 'Presencial', 'Hibrido'], true)
        || ($values['moneda_salario'] !== null && !preg_match('/^[A-Z]{3}$/D', $values['moneda_salario']))
        || !in_array($values['salario_visible'], [0, 1], true)) {
        jsonError('Revisa las condiciones de la oferta.', 422);
    }
    foreach ([['salario_minimo', 'salario_maximo'], ['anos_experiencia_minima', 'anos_experiencia_maxima']] as [$min, $max]) {
        if ($values[$min] !== null && $values[$max] !== null && (float) $values[$min] > (float) $values[$max]) {
            jsonError('El mínimo debe ser menor o igual al máximo.', 422);
        }
    }
    $expiry = $values['fecha_vencimiento'];
    if ($expiry !== null && strlen($expiry) === 10) {
        $expiry .= ' 23:59:59';
    }
    if ($expiry !== null) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $expiry, new DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d H:i:s') !== $expiry) {
            jsonError('La fecha de vencimiento no es válida.', 422);
        }
    }
    if ($expiry === null && ($crear || $publicar)) {
        $expiry = gmdate('Y-m-d H:i:s', time() + 86400 * max(1, min(3650, (int) ($param['dias_expiracion_oferta'] ?? 30))));
    }
    if ($publicar && empty($anterior['fecha_publicacion']) && (!$values['id_area'] || !$values['descripcion']
        || !$values['modalidad'] || !$values['ubicacion'])) {
        jsonError('Completa el área, la descripción, la modalidad y la ubicación para publicar.', 422);
    }
    if (($publicar || (array_key_exists('fecha_vencimiento', $in) && $estado === 'activa'))
        && ($expiry === null || $expiry <= gmdate('Y-m-d H:i:s'))) {
        jsonError('Indica una fecha de vencimiento futura.', 422);
    }
    $values['fecha_vencimiento'] = $expiry;
    $values['fecha_publicacion'] = $anterior['fecha_publicacion'] ?? ($publicar ? gmdate('Y-m-d H:i:s') : null);
    $values['estado'] = $estado;
    $recalculo = false;
    foreach (['id_area', 'id_nivel_formacion', 'anos_experiencia_minima', 'anos_experiencia_maxima'] as $key) {
        $recalculo = $recalculo || ($anterior[$key] ?? null) !== $values[$key];
    }
    if ($crear) {
        $values += ['id_empresa' => $empresa, 'codigo_oferta' => 'OFE-' . strtoupper(bin2hex(random_bytes(8)))];
        empresaQuery($pdo, 'INSERT INTO oferta_laboral (' . implode(', ', array_keys($values)) . ') VALUES ('
            . implode(', ', array_fill(0, count($values), '?')) . ')', array_values($values));
        $id = (int) $pdo->lastInsertId();
    } else {
        $sets = array_map(static fn ($key) => $key . ' = ?', array_keys($values));
        empresaQuery($pdo, 'UPDATE oferta_laboral SET ' . implode(', ', $sets) . ' WHERE id_oferta_laboral = ? AND id_empresa = ?',
            [...array_values($values), $id, $empresa]);
    }

    if (array_key_exists('requisitos', $in)) {
        if (!is_array($in['requisitos']) || !array_is_list($in['requisitos']) || count($in['requisitos']) > 100) {
            jsonError('Revisa la lista de requisitos.', 422);
        }
        $original = array_column($anterior['requisitos'] ?? [], null, 'id_catalogo_item');
        $nuevos = [];
        foreach ($in['requisitos'] as $req) {
            if (!is_array($req)) {
                jsonError('Revisa los requisitos.', 422);
            }
            $item = $req['id_catalogo_item'] ?? null;
            $categories = ['habilidad', 'tecnologia', 'idioma', 'formacion', 'certificacion'];
            if (is_array($item)) {
                $categoria = $item['categoria'] ?? '';
                if (!in_array($categoria, $categories, true)) {
                    jsonError('Categoría de requisito inválida.', 422);
                }
                $categories = [$categoria];
            }
            $existing = is_scalar($item) && isset($original[(int) $item]) ? (int) $item : null;
            $item = ofertaCatalogo($pdo, $item, $categories, $actor, $existing);
            $required = empresaInt($req['obligatorio'] ?? 1, 0);
            if (!$item || isset($nuevos[$item]) || $required > 1) {
                jsonError('Revisa requisitos repetidos u obligatorios.', 422);
            }
            $nivel = authText($req, 'nivel_requerido', 50, false) ?: null;
            $nuevos[$item] = true;
            if (isset($original[$item]) && $original[$item]['obligatorio'] === $required
                && $original[$item]['nivel_requerido'] === $nivel) {
                continue;
            }
            empresaQuery($pdo, "
                INSERT INTO requisito_oferta (id_oferta_laboral, id_catalogo_item, obligatorio, nivel_requerido)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE obligatorio = VALUES(obligatorio), nivel_requerido = VALUES(nivel_requerido)
            ", [$id, $item, $required, $nivel]);
            $recalculo = true;
        }
        foreach (array_diff_key($original, $nuevos) as $item => $req) {
            empresaQuery($pdo, 'DELETE FROM requisito_oferta WHERE id_oferta_laboral = ? AND id_catalogo_item = ?', [$id, $item]);
            $recalculo = true;
        }
    }
    if (!$crear && isset($in['asignacion'])) {
        if (array_key_exists('reclutadores', $in) || !is_array($in['asignacion']) || !is_bool($in['asignacion']['agregar'] ?? null)) {
            jsonError('Revisa la asignación del reclutador.', 422);
        }
        $rec = empresaInt($in['asignacion']['id_reclutador'] ?? null);
        $in['reclutadores'] = array_values(array_diff(array_column($anterior['reclutadores'], 'id_reclutador'), [$rec]));
        if ($in['asignacion']['agregar']) {
            $in['reclutadores'][] = $rec;
        }
    }
    if (array_key_exists('reclutadores', $in)) {
        if (!is_array($in['reclutadores']) || !array_is_list($in['reclutadores'])) {
            jsonError('Revisa la lista de reclutadores.', 422);
        }
        $actuales = array_column($anterior['reclutadores'] ?? [], 'id_reclutador');
        $ids = array_unique(array_map('empresaInt', $in['reclutadores']));
        foreach (array_diff($ids, $actuales) as $rec) {
            $stmt = empresaQuery($pdo, "
                INSERT INTO oferta_reclutador (id_oferta_laboral, id_reclutador, id_empresa)
                SELECT ?, r.id_reclutador, r.id_empresa FROM reclutador AS r
                INNER JOIN usuario AS u ON u.id_usuario = r.id_usuario
                WHERE r.id_reclutador = ? AND r.id_empresa = ? AND u.estado = 'activo'
            ", [$id, $rec, $empresa]);
            if ($stmt->rowCount() !== 1) {
                jsonError('Selecciona reclutadores activos de tu empresa.', 422);
            }
        }
        foreach (array_diff($actuales, $ids) as $rec) {
            empresaQuery($pdo, 'DELETE FROM oferta_reclutador WHERE id_oferta_laboral = ? AND id_reclutador = ? AND id_empresa = ?', [$id, $rec, $empresa]);
        }
    }
    if (!$crear && $recalculo) {
        empresaQuery($pdo, 'UPDATE coincidencia SET requiere_recalculo = 1 WHERE id_oferta_laboral = ?', [$id]);
    }
    $pdo->commit();
    jsonSuccess(['id_oferta_laboral' => $id], $crear ? 'Oferta creada.' : 'Oferta actualizada.', $crear ? 201 : 200);
} catch (Throwable $error) {
    empresaError($error, $pdo ?? null);
}
