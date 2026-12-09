<?php

require_once __DIR__ . '/../helpers/postulante.php';

const MOTOR_MATCHING = 'reglas-ponderadas-v1';
const DIMENSIONES_MATCHING = [
    'experiencia' => 'Experiencia', 'tecnologias' => 'Tecnologías', 'formacion' => 'Formación',
    'competencias' => 'Competencias', 'idiomas' => 'Idiomas',
];

function textoNivel(?string $nivel): string
{
    return strtr(mb_strtolower(trim($nivel ?? '')), ['á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u']);
}

function coberturaNivel(?string $pedido, ?string $registrado): float
{
    $pedido = textoNivel($pedido);
    $registrado = textoNivel($registrado);
    if ($pedido === '' || $pedido === $registrado) {
        return 1;
    }
    $orden = ['a1'=>1, 'a2'=>2, 'basico'=>2, 'b1'=>3, 'b2'=>4, 'intermedio'=>4,
        'c1'=>5, 'avanzado'=>5, 'c2'=>6, 'nativo'=>6, 'experto'=>6];
    if (!isset($orden[$pedido], $orden[$registrado])) {
        return 0;
    }
    return min(1, $orden[$registrado] / $orden[$pedido]);
}

function contextoMatching(PDO $pdo, int $oferta): array
{
    $puesto = postulanteQuery($pdo, '
        SELECT o.anos_experiencia_minima, o.anos_experiencia_maxima, n.nombre AS formacion
        FROM oferta_laboral AS o
        LEFT JOIN catalogo_item AS n ON n.id_catalogo_item = o.id_nivel_formacion
        WHERE o.id_oferta_laboral = ?
    ', [$oferta])->fetch();
    $requisitos = postulanteQuery($pdo, '
        SELECT i.id_catalogo_item, i.nombre, i.categoria, r.nivel_requerido, r.obligatorio
        FROM requisito_oferta AS r
        INNER JOIN catalogo_item AS i ON i.id_catalogo_item = r.id_catalogo_item
        WHERE r.id_oferta_laboral = ? ORDER BY i.categoria, i.nombre
    ', [$oferta])->fetchAll();
    $claves = array_map(fn ($key) => 'peso_' . $key, array_keys(DIMENSIONES_MATCHING));
    $claves[] = 'umbral_matching';
    $parametros = postulanteQuery($pdo, 'SELECT clave, valor FROM parametro_sistema
        WHERE clave IN (?, ?, ?, ?, ?, ?) LOCK IN SHARE MODE', $claves)->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($claves as $clave) {
        if (!is_numeric($parametros[$clave] ?? null) || $parametros[$clave] < 0 || $parametros[$clave] > 100) {
            throw new RuntimeException('Configuración de matching inválida.');
        }
    }
    return [$puesto, $requisitos, $parametros];
}

function dimensionRequisitos(array $requisitos, array $perfil): array
{
    $oferta = $candidato = $faltantes = [];
    $total = $cubierto = 0;
    foreach ($requisitos as $r) {
        $key = $r['id_catalogo_item'];
        $nombre = $r['nombre'];
        $pedido = trim($nombre . ' ' . $r['nivel_requerido']);
        $oferta[] = $pedido . ($r['obligatorio'] ? ' (obligatorio)' : ' (deseable)');
        $tiene = array_key_exists($key, $perfil);
        $candidato[] = $nombre . ' — ' . ($tiene ? ($perfil[$key] ?: 'registrado') : 'sin registro');
        $fraccion = $tiene ? coberturaNivel($r['nivel_requerido'], $perfil[$key]) : 0;
        if ($r['obligatorio'] && $fraccion < 1) {
            $faltantes[] = $pedido;
        }
        $peso = $r['obligatorio'] ? 2 : 1;
        $total += $peso;
        $cubierto += $peso * $fraccion;
    }
    return [$total ? round(100 * $cubierto / $total, 2) : null, implode('; ', $oferta),
        implode('; ', $candidato), $faltantes];
}

function dimensionFormacion(?string $requisito, array $niveles): array
{
    $orden = ['secundaria'=>1, 'tecnico'=>2, 'bachiller'=>3, 'titulado'=>4, 'licenciatura'=>4,
        'maestria'=>5, 'doctorado'=>6];
    $pedido = textoNivel($requisito);
    $puntaje = null;
    if ($pedido !== '') {
        $puntaje = 0;
        foreach ($niveles as $nombre) {
            $nivel = textoNivel($nombre);
            if ($nivel === $pedido || (isset($orden[$nivel], $orden[$pedido]) && $orden[$nivel] >= $orden[$pedido])) {
                $puntaje = 100;
                break;
            }
        }
    }
    return [$puntaje, $requisito, implode(', ', $niveles) ?: 'Sin nivel registrado', []];
}

function evaluarCoincidencia(PDO $pdo, int $oferta, int $postulante, array $contexto): array
{
    [$puesto, $requisitos, $parametros] = $contexto;
    $periodos = postulanteQuery($pdo, 'SELECT fecha_inicio, fecha_fin FROM experiencia WHERE id_postulante = ?',
        [$postulante])->fetchAll();
    $meses = calculateExperienceMonths($periodos, new DateTimeImmutable('today', new DateTimeZone('UTC')));
    $min = $puesto['anos_experiencia_minima'];
    $max = $puesto['anos_experiencia_maxima'];
    $experiencia = $min > 0 ? round(min(100, 100 * $meses / (12 * $min)), 2) : null;
    $dimensiones['experiencia'] = [$experiencia, $min === null ? null : "$min años mínimos" . ($max === null ? '' : ", máximo de referencia $max"),
        "$meses meses registrados", []];
    $niveles = postulanteQuery($pdo, 'SELECT DISTINCT n.nombre FROM formacion AS f
        INNER JOIN catalogo_item AS n ON n.id_catalogo_item = f.id_nivel_formacion
        WHERE f.id_postulante = ? ORDER BY n.nombre', [$postulante])->fetchAll(PDO::FETCH_COLUMN);
    $formacion = dimensionFormacion($puesto['formacion'], $niveles);
    $pedidos = $formacion[0] === null ? [] : [$puesto['formacion']];
    $puntos = $formacion[0] ?? 0;
    $pesos = count($pedidos);
    foreach ($requisitos as $r) {
        if ($r['categoria'] !== 'formacion') {
            continue;
        }
        $nivelesPedidos = array_filter([$r['nombre'], $r['nivel_requerido']]);
        $cumple = 100;
        foreach ($nivelesPedidos as $nivel) {
            $cumple = min($cumple, dimensionFormacion($nivel, $niveles)[0]);
        }
        $nombre = implode(' ', $nivelesPedidos);
        $pedidos[] = $nombre . ($r['obligatorio'] ? ' (obligatorio)' : ' (deseable)');
        if (!$cumple && $r['obligatorio']) {
            $formacion[3][] = $nombre;
        }
        $peso = $r['obligatorio'] ? 2 : 1;
        $puntos += $peso * $cumple;
        $pesos += $peso;
    }
    $formacion[0] = $pesos ? round($puntos / $pesos, 2) : null;
    $formacion[1] = implode('; ', $pedidos);
    $dimensiones['formacion'] = $formacion;
    $perfil = postulanteQuery($pdo, 'SELECT id_catalogo_item, nivel FROM postulante_competencia WHERE id_postulante = ?',
        [$postulante])->fetchAll(PDO::FETCH_KEY_PAIR);
    $certificados = postulanteQuery($pdo, 'SELECT DISTINCT id_catalogo_item FROM certificacion_postulante
        WHERE id_postulante = ? AND id_catalogo_item IS NOT NULL', [$postulante])->fetchAll(PDO::FETCH_COLUMN);
    $perfil += array_fill_keys($certificados, null);
    $categorias = ['tecnologias'=>['tecnologia','certificacion'], 'competencias'=>['habilidad'], 'idiomas'=>['idioma']];
    foreach ($categorias as $key => $tipos) {
        $dimensiones[$key] = dimensionRequisitos(array_filter($requisitos, fn ($r) => in_array($r['categoria'], $tipos, true)), $perfil);
    }

    $sumaPesos = 0;
    foreach ($dimensiones as $key => [$score]) {
        if ($score !== null) {
            $sumaPesos += $parametros['peso_' . $key];
        }
    }
    $total = 0;
    $faltantes = $detalles = $explicacion = [];
    foreach (DIMENSIONES_MATCHING as $key => $criterio) {
        [$puntaje, $pedido, $registrado, $faltan] = $dimensiones[$key];
        $obs = 'No aplica';
        if ($puntaje !== null) {
            $peso = $sumaPesos ? 100 * $parametros['peso_' . $key] / $sumaPesos : 0;
            $total += $puntaje * $peso / 100;
            $obs = 'Peso efectivo ' . round($peso, 2) . '%.';
            if (in_array($key, ['tecnologias', 'competencias', 'idiomas'], true)) {
                $obs .= ' Cada requisito obligatorio pesa el doble que uno deseable; un nivel inferior aporta cobertura parcial.';
            }
            if ($faltan) {
                $obs = 'Obligatorios faltantes: ' . json_encode($faltan, JSON_UNESCAPED_UNICODE) . "\n" . $obs;
                array_push($faltantes, ...$faltan);
            }
            $explicacion[] = "$criterio: $puntaje/100. Oferta: $pedido. Perfil: $registrado.";
        }
        $detalles[] = [$criterio, $pedido, $registrado, $puntaje, $obs];
    }
    $total = round($total, 2);
    $umbral = $parametros['umbral_matching'];
    $clase = (!$sumaPesos || $total < $umbral) ? 'Bajo' : (($total >= 80 && !$faltantes) ? 'Alto' : 'Medio');
    $texto = ($faltantes ? 'Obligatorios faltantes: ' . implode(', ', $faltantes) . ".\n" : '')
        . (!$sumaPesos ? "Sin criterios aplicables con ponderación positiva.\n" : '')
        . "Umbral vigente: $umbral%. " . implode("\n", $explicacion);

    postulanteQuery($pdo, 'INSERT INTO coincidencia (id_oferta_laboral, id_postulante) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE id_coincidencia = LAST_INSERT_ID(id_coincidencia)', [$oferta, $postulante]);
    $coincidencia = (int) $pdo->lastInsertId();
    postulanteQuery($pdo, 'INSERT INTO evaluacion_ia (id_coincidencia, puntaje_matching, clasificacion,
        justificacion_semantica, modelo_ia_utilizado, fecha_evaluacion) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())',
        [$coincidencia, $total, $clase, $texto, MOTOR_MATCHING]);
    $evaluacion = (int) $pdo->lastInsertId();
    $stmt = $pdo->prepare('INSERT INTO evaluacion_detalle (id_evaluacion_ia, criterio, valor_oferta,
        valor_postulante, puntaje, observacion) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($detalles as $detalle) {
        $stmt->execute([$evaluacion, ...$detalle]);
    }
    postulanteQuery($pdo, 'UPDATE coincidencia SET id_evaluacion_vigente = ?, requiere_recalculo = 0 WHERE id_coincidencia = ?',
        [$evaluacion, $coincidencia]);
    return ['id_evaluacion_ia'=>$evaluacion, 'id_postulante'=>$postulante, 'puntaje_matching'=>$total,
        'clasificacion'=>$clase, 'obligatorios_faltantes'=>$faltantes,
        'modelo_ia_utilizado'=>MOTOR_MATCHING, 'justificacion_semantica'=>$texto];
}
