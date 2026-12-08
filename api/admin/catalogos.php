<?php
// endpoint de curacion y administracion de catalogos del sistema

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/audit.php';

require_once __DIR__ . '/../helpers/csrf.php';

$session = requireRole(['administrador']);
requireCsrf();

$method = $_SERVER['REQUEST_METHOD'];
$categoriasValidas = ['area', 'habilidad', 'tecnologia', 'idioma', 'formacion'];
$estadosValidos = ['activo', 'inactivo', 'pendiente_revision'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $categoria = trim($_GET['categoria'] ?? '');
        $estado = trim($_GET['estado'] ?? '');
        $soloActivos = isset($_GET['solo_activos']) && $_GET['solo_activos'] === '1';

        $where = [];
        $params = [];

        if ($categoria !== '' && in_array($categoria, $categoriasValidas, true)) {
            $where[] = "categoria = :categoria";
            $params[':categoria'] = $categoria;
        }

        if ($soloActivos) {
            $where[] = "estado = 'activo'";
        } elseif ($estado !== '' && in_array($estado, $estadosValidos, true)) {
            $where[] = "estado = :estado";
            $params[':estado'] = $estado;
        }

        $sqlWhere = count($where) > 0 ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $pdo->prepare("
            SELECT id_catalogo_item, categoria, codigo, nombre, descripcion, origen, estado, usos_referencia, created_at
            FROM catalogo_item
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

        $porCategoria = [
            'area'       => 0,
            'habilidad'  => 0,
            'tecnologia' => 0,
            'idioma'     => 0,
            'formacion'  => 0
        ];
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
        $categoria = trim($input['categoria'] ?? '');
        $codigo = strtoupper(trim($input['codigo'] ?? ''));
        $nombre = trim($input['nombre'] ?? '');
        $descripcion = trim($input['descripcion'] ?? '');
        $origen = trim($input['origen'] ?? 'sistema');
        $estado = trim($input['estado'] ?? ($origen === 'usuario' ? 'pendiente_revision' : 'activo'));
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
            $codigo = $prefijo . '-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nombre), 0, 4)) . rand(10, 99);
        }

        $dup = $pdo->prepare("SELECT id_catalogo_item FROM catalogo_item WHERE categoria = :cat AND LOWER(nombre) = LOWER(:nom) LIMIT 1");
        $dup->execute([':cat' => $categoria, ':nom' => $nombre]);
        if ($dup->fetch()) {
            jsonError('Ya existe una opción con ese nombre en esta categoría', 409);
        }

        $ins = $pdo->prepare("
            INSERT INTO catalogo_item (categoria, codigo, nombre, descripcion, origen, estado, usos_referencia)
            VALUES (:cat, :cod, :nom, :desc, :orig, :est, 0)
        ");
        $ins->execute([
            ':cat'  => $categoria,
            ':cod'  => $codigo,
            ':nom'  => $nombre,
            ':desc' => $descripcion !== '' ? $descripcion : null,
            ':orig' => $origen,
            ':est'  => $estado
        ]);

        $nuevoId = (int)$pdo->lastInsertId();
        registrarAuditoria($pdo, 'catalogo', 'Alta en Catálogo', $actorNombre, $nombre, "Opción {$nombre} creada en categoría {$categoria}", 'OK', $session['usuario']['id_usuario']);

        jsonSuccess(['id_catalogo_item' => $nuevoId, 'codigo' => $codigo, 'nombre' => $nombre], 'Opción guardada en el catálogo', 201);
    }

    if ($method === 'PATCH' || $method === 'PUT') {
        $input = getJsonInput();
        $accion = trim($input['accion'] ?? 'editar');
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if ($accion === 'fusionar') {
            $idOrigen = (int)($input['id_origen'] ?? 0);
            $idDestino = (int)($input['id_destino'] ?? 0);

            if ($idOrigen <= 0 || $idDestino <= 0 || $idOrigen === $idDestino) {
                jsonError('Debe seleccionar dos opciones válidas y distintas para fusionar', 400);
            }

            $qItem = $pdo->prepare("SELECT * FROM catalogo_item WHERE id_catalogo_item = :id LIMIT 1");
            $qItem->execute([':id' => $idOrigen]);
            $origen = $qItem->fetch();

            $qItem->execute([':id' => $idDestino]);
            $destino = $qItem->fetch();

            if (!$origen || !$destino || $origen['categoria'] !== $destino['categoria']) {
                jsonError('Las opciones a fusionar no existen o pertenecen a categorías distintas', 404);
            }

            $pdo->beginTransaction();

            // migrar referencias en ofertas o requisitos segun la categoria
            if ($origen['categoria'] === 'area') {
                $updOf = $pdo->prepare("UPDATE oferta_laboral SET area_puesto = :nuevo WHERE LOWER(area_puesto) = LOWER(:viejo)");
                $updOf->execute([':nuevo' => $destino['nombre'], ':viejo' => $origen['nombre']]);
            } elseif (in_array($origen['categoria'], ['habilidad', 'tecnologia', 'idioma'], true)) {
                $updReq = $pdo->prepare("UPDATE requisito_oferta SET descripcion_habilidad = :nuevo WHERE LOWER(descripcion_habilidad) = LOWER(:viejo)");
                $updReq->execute([':nuevo' => $destino['nombre'], ':viejo' => $origen['nombre']]);
            }

            $updDest = $pdo->prepare("UPDATE catalogo_item SET usos_referencia = usos_referencia + :usos, estado = 'activo' WHERE id_catalogo_item = :id");
            $updDest->execute([':usos' => (int)$origen['usos_referencia'], ':id' => $idDestino]);

            $updOrig = $pdo->prepare("UPDATE catalogo_item SET usos_referencia = 0, estado = 'inactivo' WHERE id_catalogo_item = :id");
            $updOrig->execute([':id' => $idOrigen]);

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

        $stmt = $pdo->prepare("SELECT * FROM catalogo_item WHERE id_catalogo_item = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $item = $stmt->fetch();
        if (!$item) {
            jsonError('Opción de catálogo no encontrada', 404);
        }

        if ($accion === 'aprobar') {
            $upd = $pdo->prepare("UPDATE catalogo_item SET estado = 'activo' WHERE id_catalogo_item = :id");
            $upd->execute([':id' => $id]);
            registrarAuditoria($pdo, 'catalogo', 'Aprobación de Término', $actorNombre, $item['nombre'], "Sugerencia {$item['nombre']} aprobada en categoría {$item['categoria']}", 'OK', $session['usuario']['id_usuario']);
            jsonSuccess(['id_catalogo_item' => $id, 'estado' => 'activo'], 'Término aprobado y visible en el catálogo');
        }

        if ($accion === 'toggle') {
            $nuevoEstado = $item['estado'] === 'activo' ? 'inactivo' : 'activo';
            $upd = $pdo->prepare("UPDATE catalogo_item SET estado = :est WHERE id_catalogo_item = :id");
            $upd->execute([':est' => $nuevoEstado, ':id' => $id]);
            registrarAuditoria($pdo, 'catalogo', 'Cambio de Visibilidad', $actorNombre, $item['nombre'], "Opción {$item['nombre']} cambió a {$nuevoEstado}", 'OK', $session['usuario']['id_usuario']);
            jsonSuccess(['id_catalogo_item' => $id, 'estado' => $nuevoEstado], 'Visibilidad actualizada');
        }

        // edicion de campos
        $codigo = strtoupper(trim($input['codigo'] ?? $item['codigo']));
        $nombre = trim($input['nombre'] ?? $item['nombre']);
        $descripcion = trim($input['descripcion'] ?? ($item['descripcion'] ?? ''));
        $estado = trim($input['estado'] ?? $item['estado']);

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

        registrarAuditoria($pdo, 'catalogo', 'Edición de Catálogo', $actorNombre, $nombre, "Opción {$item['nombre']} actualizada a {$nombre}", 'OK', $session['usuario']['id_usuario']);
        jsonSuccess(['id_catalogo_item' => $id], 'Opción actualizada correctamente');
    }

    if ($method === 'DELETE') {
        $input = getJsonInput();
        $id = (int)($input['id_catalogo_item'] ?? ($_GET['id_catalogo_item'] ?? 0));
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if ($id <= 0) {
            jsonError('Identificador de catálogo requerido', 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM catalogo_item WHERE id_catalogo_item = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $item = $stmt->fetch();

        if (!$item) {
            jsonError('Opción no encontrada', 404);
        }

        if ((int)$item['usos_referencia'] > 0) {
            jsonError('No se puede eliminar una opción con usos activos. Utilice Fusionar u Ocultar', 409);
        }

        $del = $pdo->prepare("DELETE FROM catalogo_item WHERE id_catalogo_item = :id");
        $del->execute([':id' => $id]);

        registrarAuditoria($pdo, 'catalogo', 'Eliminación en Catálogo', $actorNombre, $item['nombre'], "Opción {$item['nombre']} sin usos eliminada del catálogo", 'OK', $session['usuario']['id_usuario']);
        jsonSuccess(['id_catalogo_item' => $id], 'Opción eliminada correctamente');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError('Error al gestionar catálogos', 500, ['internal' => $e->getMessage()]);
}
