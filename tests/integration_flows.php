<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$public = new TestClient($base);
$empresa = new TestClient($base);
$candidato = new TestClient($base);
$reclutador = new TestClient($base);
$admin = new TestClient($base);
$ajena = new TestClient($base);
$sinAsignar = new TestClient($base);

$case('SEG-01', 'Endpoints privados sin cookie', '401 en los cuatro módulos', function () use ($public) {
    foreach (['empresa', 'postulante', 'reclutador', 'admin'] as $role) {
        $public->request("api/$role/dashboard.php", 401);
    }
});
$case('RF-01', 'Credenciales de semilla de los cuatro roles', 'Login y sesión persistente', function () use ($empresa, $candidato, $reclutador, $admin) {
    $cuentas = [
        [$empresa, 'empresa', 'Empresa2026*', 'empresa'],
        [$candidato, 'postulante', 'Postulante2026*', 'postulante'],
        [$reclutador, 'reclutador', 'Reclutador2026*', 'reclutador'],
        [$admin, 'admin', 'Admin2026*', 'administrador'],
    ];
    foreach ($cuentas as [$cliente, $correo, $clave, $rol]) {
        $cliente->login("$correo@talentmatch.com", $clave);
        $sesion = $cliente->request('api/auth/me.php', 200);
        check($sesion['usuario']['rol'] === $rol, 'Rol de sesión incorrecto.');
    }
});
$case('SEG-02', 'Cookie de postulante en API de empresa', '403 por rol', fn () => $candidato->request('api/empresa/ofertas.php', 403));
$case('SEG-03', 'Mutación sin token y con token inválido', '403 en ambos casos', function () use ($empresa) {
    foreach (['', 'token-incorrecto'] as $token) {
        $empresa->request('api/empresa/ofertas.php', 403, 'POST', [], $token);
    }
});
$oferta = [
    'titulo_puesto' => "Integración O'Reilly", 'descripcion' => 'Vacante técnica de verificación',
    'id_area' => 1, 'id_nivel_formacion' => 16, 'anos_experiencia_minima' => 1, 'modalidad' => 'Remoto',
    'ubicacion' => 'Lima', 'estado' => 'borrador', 'reclutadores' => [1],
    'requisitos' => array_map(fn ($id) => ['id_catalogo_item' => $id, 'nivel_requerido' => 'Intermedio', 'obligatorio' => 1], [4, 8, 10]),
];
[$primera, $segunda, $cerrada] = $case('RF-02', 'Tres borradores, requisitos y reclutador', 'Ofertas publicadas y una cerrada', function () use ($empresa, $oferta, $pdo) {
    $ids = [];
    for ($i = 0; $i < 3; $i++) {
        $id = $empresa->request('api/empresa/ofertas.php', 201, 'POST', $oferta)['id_oferta_laboral'];
        check($pdo->query("SELECT estado FROM oferta_laboral WHERE id_oferta_laboral = $id")->fetchColumn() === 'borrador', 'Faltó crear el borrador.');
        $empresa->request("api/empresa/ofertas.php?id=$id", 200, 'PATCH', ['estado' => 'activa']);
        $ids[] = $id;
    }
    $empresa->request("api/empresa/ofertas.php?id={$ids[2]}", 200, 'PATCH', ['estado' => 'cerrada']);
    return $ids;
});

$case('SEG-04', 'Otra empresa y reclutador no asignado', '403/404 por pertenencia', function () use ($ajena, $sinAsignar, $primera) {
    $ajena->login('empresa6@ejemplo.com', 'Prueba2026*');
    $ajena->request("api/empresa/ofertas.php?id=$primera", 404, 'PATCH', ['estado' => 'cerrada']);
    $sinAsignar->login('reclutador9@ejemplo.com', 'Prueba2026*');
    $sinAsignar->request("api/reclutador/ofertas.php?id=$primera", 403);
});
$case('SEG-05', 'Búsqueda con apóstrofo literal', '200 y solo coincidencias textuales', function () use ($admin) {
    $rows = $admin->request('api/admin/empresas.php?q=' . rawurlencode("O'Reilly — sin coincidencias"), 200);
    check($rows === [], 'El filtro devolvió registros ajenos al texto buscado.');
});
$case('RF-03', 'Perfil, competencias existentes y nueva biografía', 'Perfil persistido y métricas presentes', function () use ($candidato) {
    $candidato->request('api/postulante/perfil.php', 200, 'PUT', ['resumen_biografico' => 'Perfil de integración']);
    $p = $candidato->request('api/postulante/perfil.php', 200);
    check($p['resumen_biografico'] === 'Perfil de integración' && isset($p['porcentaje_completitud'], $p['anos_experiencia']), 'Perfil o métricas incorrectos.');
});
$pdf = "$temporary/primero.pdf";
$pdf2 = "$temporary/segundo.pdf";
writePdf($pdf, 'Curriculum inicial');
writePdf($pdf2, 'Curriculum actualizado');
$fake = "$temporary/texto.txt";
file_put_contents($fake, 'Contenido de texto sin estructura PDF.');
$case('SEG-06', 'Texto renombrado como PDF', '400 por archivo inválido', fn () => $candidato->request(
    'api/postulante/cv.php', 400, 'POST', ['cv' => new CURLFile($fake, 'application/pdf', 'falso.pdf')]));
$cv = $case('RF-04', 'PDF válido y favorito', 'CV vigente y favorito persistido', function () use ($candidato, $primera, $pdf) {
    $id = $candidato->request('api/postulante/cv.php', 201, 'POST', ['cv' => new CURLFile($pdf, 'application/pdf')])['id_curriculum'];
    $candidato->request('api/postulante/favoritas.php', 200, 'POST', ['id_oferta_laboral' => $primera]);
    $rows = $candidato->request('api/postulante/favoritas.php', 200);
    check(in_array($primera, array_column($rows, 'id_oferta_laboral'), true), 'Favorito ausente.');
    return $id;
});
$case('SEG-07', 'Ruta directa Apache y descarga desde otra cuenta', '403 en ambas rutas', function () use ($pdo, $cv, $public, $sinAsignar, $temporary) {
    $path = $pdo->query("SELECT ruta_archivo FROM curriculum WHERE id_curriculum = $cv")->fetchColumn();
    check(is_file("$temporary/site/$path"), 'El archivo para la prueba Apache no existe.');
    $public->request($path, 403, raw: true);
    $sinAsignar->request("api/cv/descargar.php?id=$cv", 403);
});
[$app, $retiro] = $case('RF-05', 'Dos postulaciones y carga de un segundo PDF', 'Evaluación inicial y primer CV congelado', function () use ($candidato, $primera, $segunda, $cv, $pdf2) {
    $first = $candidato->request('api/postulante/postulaciones.php', 201, 'POST', ['id_oferta_laboral' => $primera]);
    $second = $candidato->request('api/postulante/postulaciones.php', 201, 'POST', ['id_oferta_laboral' => $segunda]);
    $replacement = $candidato->request('api/postulante/cv.php', 201, 'POST', ['cv' => new CURLFile($pdf2, 'application/pdf')]);
    $id = $first['id_postulacion'];
    $stored = $candidato->request("api/postulante/postulaciones.php?id=$id", 200);
    check($stored['id_curriculum'] === $cv && $replacement['id_curriculum'] !== $cv, 'Se perdió el CV congelado.');
    check($first['evaluacion']['modelo_ia_utilizado'] === 'reglas-ponderadas-v1', 'No se ejecutó la evaluación inicial.');
    return [$id, $second['id_postulacion']];
});
$case('SEG-08', 'Duplicado, oferta cerrada y oferta vencida', '409, 400 y 400', function () use ($candidato, $primera, $cerrada, $pdo) {
    $candidato->request('api/postulante/postulaciones.php', 409, 'POST', ['id_oferta_laboral' => $primera]);
    $candidato->request('api/postulante/postulaciones.php', 400, 'POST', ['id_oferta_laboral' => $cerrada]);
    $pdo->prepare("UPDATE oferta_laboral SET estado = 'activa', fecha_vencimiento = UTC_TIMESTAMP() - INTERVAL 1 MINUTE
        WHERE id_oferta_laboral = ?")->execute([$cerrada]);
    $candidato->request('api/postulante/postulaciones.php', 400, 'POST', ['id_oferta_laboral' => $cerrada]);
});
$case('RF-06', 'Oferta asignada, ranking y descarga autorizada', 'Ranking vigente, 5 criterios y PDF', function () use ($reclutador, $primera, $cv, $pdf) {
    $list = $reclutador->request('api/reclutador/ofertas.php', 200);
    check(in_array($primera, array_column($list, 'id_oferta_laboral'), true), 'La oferta asignada no aparece.');
    $reclutador->request('api/reclutador/matching.php', 201, 'POST', ['id_oferta_laboral' => $primera, 'ambito' => 'postulados']);
    $rows = $reclutador->request("api/reclutador/matching.php?id_oferta_laboral=$primera&id_postulante=1", 200);
    $row = $rows[0];
    check(count($row['detalle']) === 5 && count($row['historial']) === 2 && $row['clasificacion'] === 'Medio'
        && $row['obligatorios_faltantes'] === ['Python Intermedio'], 'Ranking o historial inconsistente.');
    $actual = $reclutador->request("api/cv/descargar.php?id=$cv", 200, raw: true);
    check($actual === file_get_contents($pdf), 'No se descargó la versión congelada.');
});
$message = 'Trae tu portafolio <strong>literal</strong> & notas.';
$case('RF-07', 'Preselección, entrevista y mensaje interno', 'Etapa y comunicaciones persistidas', function () use ($reclutador, $app, $message) {
    $keys = ['id_postulacion' => $app];
    $reclutador->request('api/reclutador/postulaciones.php', 200, 'PATCH', $keys + [
        'estado' => 'preseleccionado', 'nota' => 'Revisión completada', 'visible_postulante' => true,
    ]);
    $reclutador->request('api/reclutador/entrevistas.php', 201, 'POST', $keys + [
        'fecha_hora' => gmdate('Y-m-d H:i:s', time() + 86400), 'enlace' => 'https://example.test/entrevista',
        'mensaje' => 'Conversación técnica',
    ]);
    $reclutador->request('api/reclutador/mensajes.php', 201, 'POST', $keys + ['asunto' => 'Portafolio', 'contenido' => $message]);
});
$storedMessage = $case('RF-08', 'Seguimiento y retiro de la segunda postulación', 'Etapa, entrevista, mensaje y retiro definitivo',
    function () use ($candidato, $app, $retiro, $segunda, $message, $pdo) {
        $current = $candidato->request("api/postulante/postulaciones.php?id=$app", 200);
        check($current['estado'] === 'entrevista' && $current['entrevistas'][0]['mensaje'] === 'Conversación técnica'
            && in_array('preseleccionado', array_column($current['historial'], 'estado_nuevo'), true)
            && $current['mensajes'][0]['contenido'] === $message, 'Seguimiento incompleto.');
        $candidato->request('api/postulante/postulaciones.php', 200, 'PATCH', ['id_postulacion' => $retiro]);
        check($pdo->query("SELECT estado FROM postulacion WHERE id_postulacion = $retiro")->fetchColumn() === 'retirada', 'Retiro ausente.');
        $candidato->request('api/postulante/postulaciones.php', 409, 'POST', ['id_oferta_laboral' => $segunda]);
        return ['texto' => $current['mensajes'][0]['contenido']];
    });
$case('SEG-09', 'Marcado HTML inerte en mensaje persistido', 'Escape del cliente aplicado al texto', function () use ($root, $storedMessage) {
    $proc = proc_open(['node', "$root/tests/verify_escape.cjs", $root, $storedMessage['texto']],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true]);
    check(is_resource($proc), 'Se requiere Node.js para comprobar el escape del cliente.');
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    check(proc_close($proc) === 0, $errors ?: 'Falló la comprobación del escape.');
    check(trim($output) === 'OK', 'El texto almacenado no superó la comprobación.');
});
$case('SEG-10', 'Invitación incorrecta y correcta ya vencida', '400 para ambas invitaciones', function () use ($pdo, $public) {
    $email = 'maria.invitada@techcorp.com';
    $public->request('api/auth/activar-cuenta.php', 400, 'POST', compact('email') + ['token' => 'incorrecto', 'consultar' => true]);
    $pdo->exec("UPDATE usuario SET token_expira_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE email = 'maria.invitada@techcorp.com'");
    $public->request('api/auth/activar-cuenta.php', 400, 'POST', compact('email') + ['token' => 'invitacion_demo_2026', 'consultar' => true]);
});

$case('RF-09', 'Verificación, suspensión y reactivación de empresa', 'Verificación intacta y acceso restaurado', function () use ($admin, $pdo) {
    $endpoint = 'api/admin/empresas.php';
    $keys = ['id_empresa' => 1];
    $admin->request($endpoint, 200, 'PATCH', $keys + ['estado_verificacion' => 'verificada', 'observacion_verificacion' => 'RUC contrastado']);
    $admin->request($endpoint, 200, 'PATCH', $keys + ['suspendida' => 1]);
    $suspended = $admin->request($endpoint . '?estado=suspendida', 200);
    check(in_array(1, array_column($suspended, 'id_empresa'), true), 'La suspensión no aparece en el filtro.');
    $admin->request($endpoint, 200, 'PATCH', $keys + ['suspendida' => 0]);
    $value = $pdo->query("SELECT CONCAT_WS('/', e.estado_verificacion, e.suspendida, e.observacion_verificacion, u.estado)
        FROM empresa AS e INNER JOIN usuario AS u ON u.id_usuario = e.id_usuario WHERE id_empresa = 1")->fetchColumn();
    check($value === 'verificada/0/RUC contrastado/activo', 'Se alteró la verificación o el acceso.');
});
$case('RF-10', 'Catálogo pendiente, aprobación y fusión', 'Referencia migrada y origen inactivo', function () use ($admin, $pdo, $primera) {
    $endpoint = 'api/admin/catalogos.php';
    $id = $admin->request($endpoint, 201, 'POST', ['categoria' => 'habilidad', 'nombre' => 'Comunicación aplicada',
        'estado' => 'pendiente_revision'])['id_catalogo_item'];
    $pdo->prepare('INSERT INTO requisito_oferta (id_oferta_laboral, id_catalogo_item, obligatorio) VALUES (?, ?, 1)')->execute([$primera, $id]);
    $admin->request($endpoint, 200, 'PATCH', ['accion' => 'aprobar', 'id_catalogo_item' => $id]);
    $admin->request($endpoint, 200, 'PATCH', ['accion' => 'fusionar', 'id_origen' => $id, 'id_destino' => 4]);
    check($pdo->query("SELECT CONCAT(estado, '/', id_catalogo_destino) FROM catalogo_item WHERE id_catalogo_item = $id")->fetchColumn() === 'inactivo/4'
        && (int) $pdo->query("SELECT COUNT(*) FROM requisito_oferta WHERE id_catalogo_item = $id")->fetchColumn() === 0, 'Fusión incompleta.');
});
$case('RF-11', 'Cambio de umbral y motivo', 'Historial 60 → 61 y coincidencias pendientes', function () use ($admin, $pdo) {
    $pdo->exec('UPDATE coincidencia SET requiere_recalculo = 0');
    $admin->request('api/admin/parametros.php', 200, 'PUT', ['parametros' => ['umbral_matching' => 61], 'motivo' => 'Verificación integral']);
    $rows = $admin->request('api/admin/parametros.php', 200)['historial'];
    $h = $rows[0];
    check($h['clave'] === 'umbral_matching' && $h['valor_anterior'] === '60' && $h['valor_nuevo'] === '61'
        && $h['motivo'] === 'Verificación integral' && $h['id_usuario_actor'] === 4, 'Historial incorrecto.');
    check((int) $pdo->query('SELECT COUNT(*) FROM coincidencia WHERE requiere_recalculo = 0')->fetchColumn() === 0, 'Faltó invalidar el ranking.');
});
$case('RF-12', 'Indicadores públicos y cierre de cuatro sesiones', 'Conteos de BD y 401 tras logout',
    function () use ($public, $pdo, $empresa, $candidato, $reclutador, $admin) {
        $data = $public->request('api/public/stats.php', 200);
        $expected = [
            'empresas_verificadas' => "SELECT COUNT(*) FROM empresa WHERE estado_verificacion = 'verificada' AND suspendida = 0",
            'ofertas_activas' => "SELECT COUNT(*) FROM oferta_laboral AS o INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
                WHERE o.estado = 'activa' AND e.suspendida = 0 AND (o.fecha_vencimiento IS NULL OR o.fecha_vencimiento > UTC_TIMESTAMP())",
            'postulantes_registrados' => 'SELECT COUNT(*) FROM postulante',
            'evaluaciones_registradas' => 'SELECT COUNT(*) FROM evaluacion_ia',
        ];
        foreach ($expected as $key => $sql) {
            check($data[$key] === (int) $pdo->query($sql)->fetchColumn(), "Indicador incorrecto: $key.");
        }
        foreach ([$empresa, $candidato, $reclutador, $admin] as $cliente) {
            $cliente->request('api/auth/logout.php', 200, 'POST');
            $cliente->request('api/auth/me.php', 401);
        }
    });
