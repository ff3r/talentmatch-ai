<?php

require_once __DIR__ . '/secciones-perfil.php';
require_once __DIR__ . '/../services/matching.php';

const ETAPAS_SELECCION = ['enviada', 'en_revision', 'preseleccionado', 'entrevista', 'contratado', 'descartado'];
const ETAPAS_CERRADAS = ['retirada', 'contratado', 'descartado'];

function atenderReclutador(array $metodos, callable $accion): void
{
    $sesion = requireRole(['reclutador']);
    requireCsrf();
    $metodo = $_SERVER['REQUEST_METHOD'];
    if (!in_array($metodo, $metodos, true)) {
        jsonError('Método no permitido.', 405);
    }
    try {
        $pdo = Database::getConnection();
        if ($metodo !== 'GET') {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }
        $pdo->beginTransaction();
        $resultado = $accion($pdo, $sesion, $metodo, $metodo === 'GET' ? $_GET : getJsonInput());
        $pdo->commit();
        jsonSuccess($resultado, 'Operación completada.', $metodo === 'POST' ? 201 : 200);
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Selección: ' . $error->getMessage());
        jsonError('No se pudo completar la operación.', 500);
    }
}

function ofertaAsignada(PDO $pdo, array $sesion, int $id, bool $bloquear = false): void
{
    $existe = postulanteQuery($pdo, 'SELECT o.id_oferta_laboral FROM oferta_laboral AS o
        INNER JOIN oferta_reclutador AS a ON a.id_oferta_laboral = o.id_oferta_laboral AND a.id_empresa = o.id_empresa
        WHERE o.id_oferta_laboral = ? AND a.id_empresa = ? AND a.id_reclutador = ?'
        . ($bloquear ? ' FOR UPDATE' : ''), [$id, $sesion['perfil']['id_empresa'], $sesion['perfil']['id_reclutador']])->fetchColumn();
    if (!$existe) {
        jsonError('La oferta no está asignada a tu cuenta.', 403);
    }
}

function postulacionAsignada(PDO $pdo, array $sesion, array $input, bool $bloquear): array
{
    $id = postulanteId($input['id_postulacion'] ?? $input['id'] ?? $_GET['id'] ?? null);
    $row = postulanteQuery($pdo, 'SELECT p.id_postulacion, p.id_oferta_laboral, p.id_postulante, p.estado, t.id_usuario
        FROM postulacion AS p
        INNER JOIN postulante AS t ON t.id_postulante = p.id_postulante
        INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
        INNER JOIN oferta_reclutador AS a ON a.id_oferta_laboral = o.id_oferta_laboral AND a.id_empresa = o.id_empresa
        WHERE p.id_postulacion = ? AND a.id_empresa = ? AND a.id_reclutador = ?' . ($bloquear ? ' FOR UPDATE' : ''),
        [$id, $sesion['perfil']['id_empresa'], $sesion['perfil']['id_reclutador']])->fetch();
    if (!$row) {
        jsonError('Postulación no disponible.', 403);
    }
    return $row;
}

function cambiarEtapa(PDO $pdo, array $app, int $actor, string $estado, string $nota, bool $visible): void
{
    if (in_array($app['estado'], ETAPAS_CERRADAS, true) || $estado === $app['estado']) {
        jsonError('La postulación está cerrada o ya se encuentra en esa etapa.', 409);
    }
    postulanteQuery($pdo, 'UPDATE postulacion SET estado = ? WHERE id_postulacion = ?', [$estado, $app['id_postulacion']]);
    postulanteQuery($pdo, 'INSERT INTO historial_postulacion
        (id_postulacion, id_usuario_actor, estado_anterior, estado_nuevo, nota, visible_postulante, fecha_evento)
        VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', [$app['id_postulacion'], $actor, $app['estado'], $estado, $nota, (int) $visible]);
}

function candidatosOferta(PDO $pdo, int $oferta, bool $soloPostulados, ?int $id = null): array
{
    $sql = "SELECT p.id_postulante, u.nombre_completo, p.titular_profesional, p.ciudad, p.pais, p.disponibilidad,
            p.resumen_biografico, a.id_postulacion, a.estado, a.id_curriculum, cv.nombre_archivo, cv.ruta_archivo,
            c.requiere_recalculo, e.id_evaluacion_ia, e.puntaje_matching, e.clasificacion,
            e.justificacion_semantica, e.modelo_ia_utilizado, e.fecha_evaluacion
        FROM postulante AS p
        INNER JOIN usuario AS u ON u.id_usuario = p.id_usuario
        LEFT JOIN postulacion AS a ON a.id_postulante = p.id_postulante AND a.id_oferta_laboral = ?
        LEFT JOIN curriculum AS cv ON cv.id_curriculum = a.id_curriculum
        LEFT JOIN coincidencia AS c ON c.id_postulante = p.id_postulante AND c.id_oferta_laboral = ?
        LEFT JOIN evaluacion_ia AS e ON e.id_evaluacion_ia = c.id_evaluacion_vigente AND e.modelo_ia_utilizado = ?
            AND c.requiere_recalculo = 0
        WHERE " . ($soloPostulados ? 'a.id_postulacion IS NOT NULL' : "(u.estado = 'activo' OR a.id_postulacion IS NOT NULL)");
    $args = [$oferta, $oferta, MOTOR_MATCHING];
    if ($id !== null) {
        $sql .= ' AND p.id_postulante = ?';
        $args[] = $id;
    }
    $rows = postulanteQuery($pdo, $sql . ' ORDER BY e.puntaje_matching DESC, u.nombre_completo, p.id_postulante', $args)->fetchAll();
    foreach ($rows as &$row) {
        $disponible = $row['ruta_archivo'] !== null && cvFile($row['ruta_archivo']) !== null;
        $row['url_cv'] = $disponible ? '../api/cv/descargar.php?id=' . $row['id_curriculum'] : null;
        unset($row['ruta_archivo']);
    }
    return $rows;
}

function detallesEvaluacion(PDO $pdo, array $evaluacion): array
{
    if ($evaluacion['id_evaluacion_ia'] === null) {
        return ['detalle' => [], 'obligatorios_faltantes' => []];
    }
    $detalles = postulanteQuery($pdo, 'SELECT criterio, valor_oferta, valor_postulante, puntaje, observacion
        FROM evaluacion_detalle WHERE id_evaluacion_ia = ? ORDER BY id_evaluacion_detalle', [$evaluacion['id_evaluacion_ia']])->fetchAll();
    $faltantes = [];
    foreach ($detalles as $d) {
        $linea = explode("\n", $d['observacion'] ?? '', 2)[0];
        $prefijo = 'Obligatorios faltantes: ';
        if (str_starts_with($linea, $prefijo)) {
            array_push($faltantes, ...(json_decode(substr($linea, strlen($prefijo)), true) ?: []));
        }
    }
    return ['detalle'=>$detalles, 'obligatorios_faltantes'=>$faltantes];
}
