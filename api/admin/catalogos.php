<?php
// endpoint de curacion y administracion de catalogos del sistema

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/audit.php';

require_once __DIR__ . '/../helpers/auth-input.php';

$session = requireRole(['administrador']);
requireCsrf();

$method = $_SERVER['REQUEST_METHOD'];
$categoriasValidas = ['area', 'habilidad', 'tecnologia', 'idioma', 'formacion', 'certificacion'];
$estadosValidos = ['activo', 'inactivo', 'pendiente_revision'];

const USOS_CATALOGO = '(SELECT COUNT(*) FROM oferta_laboral WHERE id_area = c.id_catalogo_item)
    + (SELECT COUNT(*) FROM oferta_laboral WHERE id_nivel_formacion = c.id_catalogo_item)
    + (SELECT COUNT(*) FROM requisito_oferta WHERE id_catalogo_item = c.id_catalogo_item)
    + (SELECT COUNT(*) FROM postulante_competencia WHERE id_catalogo_item = c.id_catalogo_item)
    + (SELECT COUNT(*) FROM formacion WHERE id_nivel_formacion = c.id_catalogo_item)
    + (SELECT COUNT(*) FROM certificacion_postulante WHERE id_catalogo_item = c.id_catalogo_item)
    + (SELECT COUNT(*) FROM catalogo_item WHERE id_catalogo_destino = c.id_catalogo_item)';

function catalogoItem(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT c.id_catalogo_item, c.categoria, c.codigo, c.nombre, c.descripcion, c.estado,
        c.id_catalogo_destino, ' . USOS_CATALOGO . ' AS usos_referencia
        FROM catalogo_item AS c WHERE c.id_catalogo_item = ? FOR UPDATE');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: [];
}

function migrarCatalogo(PDO $pdo, int $origen, int $destino): void
{
    // si las dos opciones ya existen, conservar el requisito obligatorio y el nivel del destino ante empate
    $stmt = $pdo->prepare('UPDATE requisito_oferta AS d INNER JOIN requisito_oferta AS o
        ON d.id_oferta_laboral = o.id_oferta_laboral
        SET d.nivel_requerido = CASE WHEN o.obligatorio > d.obligatorio
                THEN COALESCE(o.nivel_requerido, d.nivel_requerido) ELSE COALESCE(d.nivel_requerido, o.nivel_requerido) END,
            d.obligatorio = GREATEST(d.obligatorio, o.obligatorio)
        WHERE o.id_catalogo_item = ? AND d.id_catalogo_item = ?');
    $stmt->execute([$origen, $destino]);
    $stmt = $pdo->prepare('UPDATE postulante_competencia AS d INNER JOIN postulante_competencia AS o
        ON d.id_postulante = o.id_postulante SET d.nivel = COALESCE(d.nivel, o.nivel)
        WHERE o.id_catalogo_item = ? AND d.id_catalogo_item = ?');
    $stmt->execute([$origen, $destino]);
    foreach (['requisito_oferta' => 'id_oferta_laboral', 'postulante_competencia' => 'id_postulante'] as $tabla => $clave) {
        $stmt = $pdo->prepare("DELETE o FROM $tabla AS o INNER JOIN $tabla AS d ON d.$clave = o.$clave
            WHERE o.id_catalogo_item = ? AND d.id_catalogo_item = ?");
        $stmt->execute([$origen, $destino]);
    }
    $referencias = [
        ['oferta_laboral', 'id_area'], ['oferta_laboral', 'id_nivel_formacion'], ['formacion', 'id_nivel_formacion'],
        ['requisito_oferta', 'id_catalogo_item'], ['postulante_competencia', 'id_catalogo_item'],
        ['certificacion_postulante', 'id_catalogo_item'], ['catalogo_item', 'id_catalogo_destino'],
    ];
    foreach ($referencias as [$tabla, $columna]) {
        $stmt = $pdo->prepare("UPDATE $tabla SET $columna = ? WHERE $columna = ?");
        $stmt->execute([$destino, $origen]);
    }
    $stmt = $pdo->prepare("UPDATE catalogo_item SET id_catalogo_destino = ?, estado = 'inactivo' WHERE id_catalogo_item = ?");
    $stmt->execute([$destino, $origen]);
    $pdo->exec('UPDATE coincidencia SET requiere_recalculo = 1');
}

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $categoria = authText($_GET, 'categoria', 30, false);
        $estado = authText($_GET, 'estado', 30, false);
        $soloActivos = isset($_GET['solo_activos']) && $_GET['solo_activos'] === '1';

        $where = [];
        $params = [];

        if ($categoria !== '' && in_array($categoria, $categoriasValidas, true)) {
            $where[] = "c.categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        if ($soloActivos) {
            $where[] = "c.estado = 'activo'";
        } elseif ($estado !== '' && in_array($estado, $estadosValidos, true)) {
            $where[] = "c.estado = :estado";
            $params[':estado'] = $estado;
        }

        $sqlWhere = count($where) > 0 ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $pdo->prepare("
            SELECT id_catalogo_item, categoria, codigo, nombre, descripcion, origen, estado, id_usuario_creador, id_catalogo_destino, created_at,
                " . USOS_CATALOGO . " AS usos_referencia
            FROM catalogo_item AS c
            $sqlWhere
            ORDER BY FIELD(estado, 'pendiente_revision', 'activo', 'inactivo'), id_catalogo_item DESC
        ");
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        // resumen global y conteo por categoria
        $resumenRow = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) AS activos,
                SUM(CASE WHEN estado = 'inactivo' THEN 1 ELSE 0 END) AS inactivos,
                SUM(CASE WHEN estado = 'pendiente_revision' THEN 1 ELSE 0 END) AS pendientes
            FROM catalogo_item
        ")->fetch();

        $catRows = $pdo->query("
            SELECT categoria, COUNT(*) AS total
            FROM catalogo_item
            GROUP BY categoria
        ")->fetchAll();

        $porCategoria = array_fill_keys($categoriasValidas, 0);
        foreach ($catRows as $r) {
            $porCategoria[$r['categoria']] = (int)$r['total'];
        }

        jsonSuccess([
            'items' => $items,
            'resumen' => [
                'total'         => (int)($resumenRow['total'] ?? 0),
                'activos'       => (int)($resumenRow['activos'] ?? 0),
                'inactivos'     => (int)($resumenRow['inactivos'] ?? 0),
                'pendientes'    => (int)($resumenRow['pendientes'] ?? 0),
                'por_categoria' => $porCategoria
            ]
        ], 'Catálogos obtenidos correctamente');
    }

    if ($method === 'POST') {
        $input = getJsonInput();
        $categoria = authText($input, 'categoria', 30, false);
        $codigo = strtoupper(authText($input, 'codigo', 30, false));
        $nombre = authText($input, 'nombre', 150, false);
        $descripcion = authText($input, 'descripcion', 255, false);
        $origen = authText($input + ['origen' => 'sistema'], 'origen', 20);
        $estado = authText($input + ['estado' => $origen === 'usuario' ? 'pendiente_revision' : 'activo'], 'estado', 30);
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if (!in_array($categoria, $categoriasValidas, true) || $nombre === '') {
            jsonError('Categoría válida y nombre son obligatorios', 400);
        }

        if (!in_array($origen, ['sistema', 'usuario'], true)) {
            $origen = 'sistema';
        }
        if (!in_array($estado, $estadosValidos, true)) {
            $estado = 'activo';
        }

        if ($codigo === '') {
            $prefijo = strtoupper(substr($categoria, 0, 3));
            $codigo = $prefijo . '-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nombre), 0, 4)) . strtoupper(bin2hex(random_bytes(3)));
        }

        $dup = $pdo->prepare("SELECT id_catalogo_item FROM catalogo_item WHERE categoria = :cat AND LOWER(nombre) = LOWER(:nom) LIMIT 1");
        $dup->execute([':cat' => $categoria, ':nom' => $nombre]);
        if ($dup->fetch()) {
            jsonError('Ya existe una opción con ese nombre en esta categoría', 409);
        }

        $pdo->beginTransaction();
        $ins = $pdo->prepare("
            INSERT INTO catalogo_item (categoria, codigo, nombre, descripcion, origen, estado, id_usuario_creador)
            VALUES (:cat, :cod, :nom, :desc, :orig, :est, :actor)
        ");
        $ins->execute([
            ':cat'  => $categoria,
            ':cod'  => $codigo,
            ':nom'  => $nombre,
            ':desc' => $descripcion !== '' ? $descripcion : null,
            ':orig' => $origen,
            ':est'  => $estado,
            ':actor' => $session['usuario']['id_usuario']
        ]);

        $nuevoId = (int)$pdo->lastInsertId();
        registrarAuditoria($pdo, 'catalogo', 'Alta en Catálogo', $actorNombre, $nombre, "Opción {$nombre} creada en categoría {$categoria}", 'OK', $session['usuario']['id_usuario']);

        $pdo->commit();

        jsonSuccess(['id_catalogo_item' => $nuevoId, 'codigo' => $codigo, 'nombre' => $nombre], 'Opción guardada en el catálogo', 201);
    }

    if ($method === 'PATCH' || $method === 'PUT') {
        $input = getJsonInput();
        $accion = authText($input + ['accion' => 'editar'], 'accion', 20);
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if ($accion === 'fusionar') {
            $idOrigen = (int)($input['id_origen'] ?? 0);
            $idDestino = (int)($input['id_destino'] ?? 0);

            if ($idOrigen <= 0 || $idDestino <= 0 || $idOrigen === $idDestino) {
                jsonError('Debe seleccionar dos opciones válidas y distintas para fusionar', 400);
            }

            $pdo->beginTransaction();
            $menor = catalogoItem($pdo, min($idOrigen, $idDestino));
            $mayor = catalogoItem($pdo, max($idOrigen, $idDestino));
            [$origen, $destino] = $idOrigen < $idDestino ? [$menor, $mayor] : [$mayor, $menor];

            if (!$origen || !$destino || $origen['categoria'] !== $destino['categoria']) {
                jsonError('Los términos deben pertenecer a la misma categoría.', 404);
            }
            if ($origen['id_catalogo_destino'] !== null || $destino['estado'] !== 'activo' || $destino['id_catalogo_destino'] !== null) {
                jsonError('El origen debe estar sin fusionar y el destino debe estar activo.', 409);
            }
            migrarCatalogo($pdo, $idOrigen, $idDestino);

            registrarAuditoria(
                $pdo,
                'catalogo',
                'Fusión de Catálogo',
                $actorNombre,
                $destino['nombre'],
                "Término {$origen['nombre']} unificado dentro de {$destino['nombre']}",
                'OK',
                $session['usuario']['id_usuario']
            );

            $pdo->commit();
            jsonSuccess(['id_origen' => $idOrigen, 'id_destino' => $idDestino], 'Fusión ejecutada correctamente');
        }

        $id = (int)($input['id_catalogo_item'] ?? 0);
        if ($id <= 0) {
            jsonError('Identificador de catálogo requerido', 400);
        }

        $pdo->beginTransaction();
        $item = catalogoItem($pdo, $id);
        if (!$item) {
            jsonError('Opción de catálogo no encontrada', 404);
        }

        if ($item['id_catalogo_destino'] !== null) {
            jsonError('El término ya fue fusionado.', 409);
        }
        if (!in_array($accion, ['aprobar', 'toggle', 'editar'], true)) {
            jsonError('Acción inválida.', 400);
        }

        if ($accion === 'aprobar') {
            $upd = $pdo->prepare("UPDATE catalogo_item SET estado = 'activo' WHERE id_catalogo_item = :id");
            $upd->execute([':id' => $id]);
            registrarAuditoria($pdo, 'catalogo', 'Aprobación de Término', $actorNombre, $item['nombre'], "Sugerencia {$item['nombre']} aprobada en categoría {$item['categoria']}", 'OK', $session['usuario']['id_usuario']);
            $pdo->commit();
            jsonSuccess(['id_catalogo_item' => $id, 'estado' => 'activo'], 'Término aprobado y visible en el catálogo');
        }

        if ($accion === 'toggle') {
            $nuevoEstado = $item['estado'] === 'activo' ? 'inactivo' : 'activo';
            $upd = $pdo->prepare("UPDATE catalogo_item SET estado = :est WHERE id_catalogo_item = :id");
            $upd->execute([':est' => $nuevoEstado, ':id' => $id]);
            registrarAuditoria($pdo, 'catalogo', 'Cambio de Visibilidad', $actorNombre, $item['nombre'], "Opción {$item['nombre']} cambió a {$nuevoEstado}", 'OK', $session['usuario']['id_usuario']);
            $pdo->commit();
            jsonSuccess(['id_catalogo_item' => $id, 'estado' => $nuevoEstado], 'Visibilidad actualizada');
        }

        // edicion de campos
        $codigo = strtoupper(authText($input + $item, 'codigo', 30, false));
        $nombre = authText($input + $item, 'nombre', 150, false);
        $descripcion = authText($input + $item, 'descripcion', 255, false);
        $estado = authText($input + $item, 'estado', 30);

        if ($nombre === '' || !in_array($estado, $estadosValidos, true)) {
            jsonError('Datos inválidos para editar la opción', 400);
        }

        $upd = $pdo->prepare("
            UPDATE catalogo_item
            SET codigo = :cod, nombre = :nom, descripcion = :desc, estado = :est
            WHERE id_catalogo_item = :id
        ");
        $upd->execute([
            ':cod'  => $codigo,
            ':nom'  => $nombre,
            ':desc' => $descripcion !== '' ? $descripcion : null,
            ':est'  => $estado,
            ':id'   => $id
        ]);

        if ($nombre !== $item['nombre'] && $item['usos_referencia'] > 0) {
            $pdo->exec('UPDATE coincidencia SET requiere_recalculo = 1');
        }
        registrarAuditoria($pdo, 'catalogo', 'Edición de Catálogo', $actorNombre, $nombre, "Opción {$item['nombre']} actualizada a {$nombre}", 'OK', $session['usuario']['id_usuario']);
        $pdo->commit();
        jsonSuccess(['id_catalogo_item' => $id], 'Opción actualizada correctamente');
    }

    if ($method === 'DELETE') {
        $input = getJsonInput();
        $id = (int)($input['id_catalogo_item'] ?? ($_GET['id_catalogo_item'] ?? 0));
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if ($id <= 0) {
            jsonError('Identificador de catálogo requerido', 400);
        }

        $pdo->beginTransaction();
        $item = catalogoItem($pdo, $id);

        if (!$item) {
            jsonError('Opción no encontrada', 404);
        }

        if ((int)$item['usos_referencia'] > 0 || $item['id_catalogo_destino'] !== null) {
            jsonError('No se puede eliminar una opción con usos activos. Utilice Fusionar u Ocultar', 409);
        }

        $del = $pdo->prepare("DELETE FROM catalogo_item WHERE id_catalogo_item = :id");
        $del->execute([':id' => $id]);

        registrarAuditoria($pdo, 'catalogo', 'Eliminación en Catálogo', $actorNombre, $item['nombre'], "Opción {$item['nombre']} sin usos eliminada del catálogo", 'OK', $session['usuario']['id_usuario']);
        $pdo->commit();
        jsonSuccess(['id_catalogo_item' => $id], 'Opción eliminada correctamente');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1062, 1451], true)) {
        jsonError('El término está duplicado o sigue referenciado.', 409);
    }
    error_log('Administración: ' . $e->getMessage());
    jsonError('Error al gestionar catálogos', 500);
}
