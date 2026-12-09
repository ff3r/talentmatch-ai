<?php

require_once __DIR__ . '/../helpers/postulante.php';
require_once __DIR__ . '/../helpers/cv.php';

$session = requireRole(['postulante']);
requireCsrf();
$id = $session['perfil']['id_postulante'];
$user = $session['usuario']['id_usuario'];
$method = $_SERVER['REQUEST_METHOD'];

$secciones = [
    'formacion' => ['id_formacion', ['institucion' => 150, 'grado_obtenido' => 150, 'descripcion' => 10000],
        ['institucion', 'grado_obtenido'], ['anio_inicio', 'anio_egreso'], [], 'id_nivel_formacion', ['formacion']],
    'experiencia' => ['id_experiencia', ['empresa' => 150, 'cargo' => 150, 'modalidad_ubicacion' => 150, 'funciones_desempenadas' => 10000],
        ['empresa', 'cargo'], [], ['fecha_inicio', 'fecha_fin'], null, []],
    'postulante_competencia' => ['id_catalogo_item', ['nivel' => 50],
        [], [], [], 'id_catalogo_item', ['habilidad', 'tecnologia', 'idioma']],
    'certificacion_postulante' => ['id_certificacion', ['nombre' => 150, 'emisor' => 150],
        ['nombre'], ['anio'], [], 'id_catalogo_item', ['certificacion']],
    'curso_postulante' => ['id_curso', ['nombre' => 150, 'institucion' => 150, 'descripcion' => 10000],
        ['nombre'], [], ['fecha_inicio', 'fecha_fin'], null, []],
    'proyecto_postulante' => ['id_proyecto', ['nombre' => 150, 'descripcion' => 10000],
        ['nombre'], [], ['fecha_inicio', 'fecha_fin'], null, []],
];

function datosPostulante(PDO $pdo, int $id): array
{
    return postulanteQuery($pdo, '
        SELECT u.nombres, u.apellidos, u.nombre_completo, u.email, u.telefono, p.numero_documento,
            p.tipo_documento, p.titular_profesional, p.resumen_biografico, p.ciudad, p.pais,
            p.url_portafolio, p.puesto_deseado, p.salario_minimo, p.moneda_salario, p.modalidad_preferida, p.disponibilidad
        FROM postulante AS p
        INNER JOIN usuario AS u ON u.id_usuario = p.id_usuario
        WHERE p.id_postulante = ?
    ', [$id])->fetch();
}

function perfilPostulante(PDO $pdo, int $id, array $secciones): array
{
    $perfil = datosPostulante($pdo, $id);
    foreach ($secciones as $table => [$pk, $textos, , $anios, $fechas, $fk]) {
        if ($table === 'postulante_competencia') {
            continue;
        }
        $fields = array_unique(array_filter([$pk, ...array_keys($textos), ...$anios, ...$fechas, $fk,
            $table === 'experiencia' ? 'periodo_original' : null, $table === 'proyecto_postulante' ? 'enlace' : null]));
        $perfil[$table] = postulanteQuery($pdo, 'SELECT ' . implode(', ', $fields)
            . " FROM {$table} WHERE id_postulante = ? ORDER BY {$pk} DESC", [$id])->fetchAll();
    }
    $perfil['postulante_competencia'] = postulanteQuery($pdo, '
        SELECT pc.id_catalogo_item, pc.nivel, c.nombre, c.categoria
        FROM postulante_competencia AS pc
        INNER JOIN catalogo_item AS c ON c.id_catalogo_item = pc.id_catalogo_item
        WHERE pc.id_postulante = ? ORDER BY c.nombre
    ', [$id])->fetchAll();
    $perfil['curriculos'] = cvVersions($pdo, $id);
    return $perfil + getProfileMetrics($pdo, $id);
}

function actualizarPerfilGeneral(PDO $pdo, int $id, int $user, array $input): void
{
    $original = datosPostulante($pdo, $id);
    $changes = $input + $original;
    if (array_key_exists('nombres', $input) || array_key_exists('apellidos', $input)) {
        $nombres = authText($changes, 'nombres', 100);
        $apellidos = authText($changes, 'apellidos', 100);
        $nombre = $nombres . ' ' . $apellidos;
        if (mb_strlen($nombre) > 150) {
            jsonError('El nombre completo debe tener como máximo 150 caracteres.', 422);
        }
        postulanteQuery($pdo, 'UPDATE usuario SET nombres = ?, apellidos = ?, nombre_completo = ? WHERE id_usuario = ?',
            [$nombres, $apellidos, $nombre, $user]);
    }
    if (array_key_exists('telefono', $input)) {
        $telefono = authText($input, 'telefono', 30, false);
        postulanteQuery($pdo, 'UPDATE usuario SET telefono = ? WHERE id_usuario = ?', [$telefono === '' ? null : $telefono, $user]);
    }
    $values = [];
    $limits = ['titular_profesional' => 150, 'resumen_biografico' => 15000, 'ciudad' => 100, 'pais' => 100,
        'puesto_deseado' => 150, 'modalidad_preferida' => 30, 'disponibilidad' => 100];
    foreach ($limits as $key => $limit) {
        if (array_key_exists($key, $input)) {
            $value = authText($input, $key, $limit, false);
            $values[$key] = $value === '' ? null : $value;
        }
    }
    if (array_key_exists('url_portafolio', $input)) {
        $values['url_portafolio'] = postulanteUrl($input, 'url_portafolio');
    }
    if (array_key_exists('salario_minimo', $input) || array_key_exists('moneda_salario', $input)) {
        $values['salario_minimo'] = postulanteMonto($changes, 'salario_minimo');
        $values['moneda_salario'] = postulanteMoneda($changes, 'moneda_salario', $values['salario_minimo']);
    }
    if ($values) {
        $sets = array_map(static fn ($key) => $key . ' = ?', array_keys($values));
        postulanteQuery($pdo, 'UPDATE postulante SET ' . implode(', ', $sets) . ' WHERE id_postulante = ?',
            [...array_values($values), $id]);
    }
}

function valorFechaPerfil(mixed $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
        || (int) $parts[1] < 1000 || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        jsonError('Ingresa una fecha válida.', 422);
    }
    return $value;
}

function guardarSeccion(PDO $pdo, int $id, string $table, array $definition, array $input, string $method): void
{
    [$pk, $textos, $required, $anios, $fechas, $fk, $categorias] = $definition;
    $rowId = isset($input['id']) ? postulanteId($input['id']) : null;
    $fields = array_unique(array_filter([$pk, ...array_keys($textos), ...$anios, ...$fechas, $fk,
        $table === 'proyecto_postulante' ? 'enlace' : null]));
    $original = [];
    if ($rowId !== null) {
        $original = postulanteQuery($pdo, 'SELECT ' . implode(', ', $fields)
            . " FROM {$table} WHERE {$pk} = ? AND id_postulante = ?", [$rowId, $id])->fetch();
        if (!$original) {
            jsonError('Registro del perfil no encontrado.', 404);
        }
    }
    if ($method === 'DELETE') {
        if ($rowId === null) {
            jsonError('Selecciona un registro del perfil.', 422);
        }
        postulanteQuery($pdo, "DELETE FROM {$table} WHERE {$pk} = ? AND id_postulante = ?", [$rowId, $id]);
        return;
    }
    $entry = $input['datos'] ?? [];
    if (!is_array($entry)) {
        jsonError('Revisa los datos del perfil.', 422);
    }
    $entry += $original;
    $values = [];
    foreach ($textos as $key => $limit) {
        $value = authText($entry, $key, $limit, in_array($key, $required, true));
        $values[$key] = $value === '' ? null : $value;
    }
    foreach ($anios as $key) {
        $value = $entry[$key] ?? '';
        if ($value !== '' && (is_bool($value) || filter_var($value, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1900, 'max_range' => (int) gmdate('Y') + 20]]) === false)) {
            jsonError('Ingresa un año válido.', 422);
        }
        $values[$key] = $value === '' ? null : (int) $value;
    }
    foreach ($fechas as $key) {
        $values[$key] = valorFechaPerfil($entry[$key] ?? null);
    }
    foreach ([['anio_inicio', 'anio_egreso'], ['fecha_inicio', 'fecha_fin']] as [$start, $end]) {
        if (isset($values[$start], $values[$end]) && $values[$start] > $values[$end]) {
            jsonError('La fecha de fin debe ser posterior o igual al inicio.', 422);
        }
    }
    if ($table === 'proyecto_postulante') {
        $values['enlace'] = postulanteUrl($entry, 'enlace');
    }
    if ($fk !== null) {
        $value = $entry[$fk] ?? '';
        $values[$fk] = $value === '' ? null : postulanteId($value);
        if ($values[$fk] === null && $table === 'postulante_competencia') {
            jsonError('Selecciona una competencia del catálogo.', 422);
        }
        if ($values[$fk] !== null && $values[$fk] !== ($original[$fk] ?? null)) {
            $item = postulanteQuery($pdo, "SELECT categoria FROM catalogo_item WHERE id_catalogo_item = ? AND estado = 'activo'",
                [$values[$fk]])->fetchColumn();
            if (!in_array($item, $categorias, true)) {
                jsonError('Selecciona un elemento válido del catálogo.', 422);
            }
        }
        if ($fk === $pk && $rowId !== null && $values[$fk] !== $rowId) {
            jsonError('Selecciona otra competencia con el botón Añadir.', 422);
        }
    }
    if ($rowId !== null) {
        $sets = array_map(static fn ($key) => $key . ' = ?', array_keys($values));
        postulanteQuery($pdo, "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE {$pk} = ? AND id_postulante = ?",
            [...array_values($values), $rowId, $id]);
        return;
    }
    $values['id_postulante'] = $id;
    $sql = "INSERT INTO {$table} (" . implode(', ', array_keys($values)) . ') VALUES ('
        . implode(', ', array_fill(0, count($values), '?')) . ')';
    if ($table === 'postulante_competencia') {
        $sql .= ' ON DUPLICATE KEY UPDATE nivel = VALUES(nivel)';
    }
    postulanteQuery($pdo, $sql, array_values($values));
}

try {
    $pdo = Database::getConnection();
    if ($method === 'GET') {
        jsonSuccess(perfilPostulante($pdo, $id, $secciones));
    }
    if (!in_array($method, ['PUT', 'POST', 'DELETE'], true)) {
        jsonError('Método no permitido.', 405);
    }
    $input = getJsonInput();
    $seccion = $input['seccion'] ?? 'general';
    $pdo->beginTransaction();
    bloquearPostulante($pdo, $id);
    if ($seccion === 'general' && $method !== 'DELETE') {
        actualizarPerfilGeneral($pdo, $id, $user, $input);
    } elseif (is_string($seccion) && isset($secciones[$seccion])) {
        guardarSeccion($pdo, $id, $seccion, $secciones[$seccion], $input, $method);
    } else {
        jsonError('Sección de perfil inválida.', 422);
    }
    marcarCoincidenciasPostulante($pdo, $id);
    $perfil = perfilPostulante($pdo, $id, $secciones);
    $pdo->commit();
    jsonSuccess($perfil, 'Perfil actualizado.');
} catch (Throwable $error) {
    postulanteError($error, $pdo ?? null);
}
