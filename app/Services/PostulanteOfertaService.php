<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostulanteOfertaService
{
    public const OFERTA_DISPONIBLE_SQL = "o.estado = 'activa' AND e.suspendida = 0
        AND (o.fecha_vencimiento IS NULL OR o.fecha_vencimiento > UTC_TIMESTAMP())";

    public function __construct(
        private readonly CvStorageService $cvStorage
    ) {}

    public function listarOfertas(
        int $idPostulante,
        array $filters = [],
        ?int $idOferta = null,
        bool $soloGuardadas = false,
        ?int $limit = null
    ): array {
        $available = self::OFERTA_DISPONIBLE_SQL;
        $where = [$soloGuardadas ? 'g.id_oferta_laboral IS NOT NULL' : $available];
        $bindings = [$idPostulante, $idPostulante, $idPostulante];

        if ($idOferta !== null) {
            $where[] = 'o.id_oferta_laboral = ?';
            $bindings[] = $idOferta;
        }

        if (($filters['area'] ?? '') !== '') {
            $areaId = filter_var($filters['area'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($areaId === false) {
                throw new RuntimeException('El identificador no es válido.', 422);
            }
            $where[] = 'o.id_area = ?';
            $bindings[] = (int) $areaId;
        }

        $modalidad = isset($filters['modalidad']) ? trim((string) $filters['modalidad']) : '';
        if ($modalidad !== '') {
            if (!in_array($modalidad, ['Presencial', 'Remoto', 'Hibrido'], true)) {
                throw new RuntimeException('Modalidad inválida.', 422);
            }
            $where[] = 'o.modalidad = ?';
            $bindings[] = $modalidad;
        }

        $word = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($word !== '') {
            if (mb_strlen($word) > 150) {
                throw new RuntimeException('Revisa el campo q.', 422);
            }
            $where[] = "(LOCATE(?, o.titulo_puesto) > 0 OR LOCATE(?, e.razon_social) > 0 OR LOCATE(?, o.descripcion) > 0 OR EXISTS (
                SELECT r.id_requisito_oferta FROM requisito_oferta AS r
                INNER JOIN catalogo_item AS t ON t.id_catalogo_item = r.id_catalogo_item
                WHERE r.id_oferta_laboral = o.id_oferta_laboral AND LOCATE(?, t.nombre) > 0
            ))";
            array_push($bindings, $word, $word, $word, $word);
        }

        if (($filters['match'] ?? '') !== '') {
            $min = filter_var($filters['match'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
            if ($min === false) {
                throw new RuntimeException('Filtro de coincidencia inválido.', 422);
            }
            $where[] = 'ev.puntaje_matching >= ?';
            $bindings[] = (int) $min;
        }

        $order = match ($filters['orden'] ?? '') {
            'match' => 'ev.puntaje_matching DESC, o.fecha_publicacion DESC',
            'salario' => 'CASE WHEN o.salario_visible = 1 THEN COALESCE(o.salario_maximo, o.salario_minimo) END DESC, o.fecha_publicacion DESC',
            default => 'COALESCE(o.fecha_publicacion, o.fecha_creacion) DESC',
        };

        $sql = "
            SELECT o.id_oferta_laboral, o.titulo_puesto, o.codigo_oferta, o.descripcion, o.funciones, o.modalidad,
                o.ubicacion, a.nombre AS area, f.nombre AS formacion, o.anos_experiencia_minima, o.anos_experiencia_maxima,
                CASE WHEN o.salario_visible = 1 THEN o.salario_minimo END AS salario_minimo,
                CASE WHEN o.salario_visible = 1 THEN o.salario_maximo END AS salario_maximo,
                CASE WHEN o.salario_visible = 1 THEN o.moneda_salario END AS moneda_salario,
                o.beneficios, o.fecha_publicacion, o.fecha_vencimiento,
                e.razon_social AS empresa, e.sector_industrial, e.ubicacion_sede, e.sitio_web,
                (SELECT COUNT(*) FROM postulacion AS pp WHERE pp.id_oferta_laboral = o.id_oferta_laboral) AS total_postulantes,
                (e.estado_verificacion = 'verificada') AS verificada, ({$available}) AS disponible,
                (g.id_oferta_laboral IS NOT NULL) AS guardada, p.id_postulacion,
                (p.id_postulacion IS NOT NULL) AS postulada, ev.puntaje_matching, ev.clasificacion,
                ev.justificacion_semantica AS explicacion
            FROM oferta_laboral AS o
            INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
            LEFT JOIN catalogo_item AS a ON a.id_catalogo_item = o.id_area
            LEFT JOIN catalogo_item AS f ON f.id_catalogo_item = o.id_nivel_formacion
            LEFT JOIN oferta_guardada AS g ON g.id_oferta_laboral = o.id_oferta_laboral AND g.id_postulante = ?
            LEFT JOIN postulacion AS p ON p.id_oferta_laboral = o.id_oferta_laboral AND p.id_postulante = ?
            LEFT JOIN coincidencia AS c ON c.id_oferta_laboral = o.id_oferta_laboral AND c.id_postulante = ? AND c.requiere_recalculo = 0
            LEFT JOIN evaluacion_ia AS ev ON ev.id_evaluacion_ia = c.id_evaluacion_vigente
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$order}, o.id_oferta_laboral DESC
        ";

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return array_map(static fn ($row) => (array) $row, DB::select($sql, $bindings));
    }

    public function listarPostulaciones(int $idPostulante, ?int $idPostulacion = null, ?int $limit = null): array
    {
        $sql = "
            SELECT p.id_postulacion, p.id_oferta_laboral, p.codigo_postulacion, p.fecha_postulacion, p.estado,
                p.id_curriculum, p.pretension_salarial, p.moneda_pretension, p.disponibilidad, p.mensaje,
                cv.nombre_archivo AS nombre_cv, cv.ruta_archivo, o.titulo_puesto, e.razon_social AS empresa,
                ev.puntaje_matching
            FROM postulacion AS p
            INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
            INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
            LEFT JOIN curriculum AS cv ON cv.id_curriculum = p.id_curriculum
            LEFT JOIN coincidencia AS c ON c.id_oferta_laboral = o.id_oferta_laboral AND c.id_postulante = p.id_postulante
                AND c.requiere_recalculo = 0
            LEFT JOIN evaluacion_ia AS ev ON ev.id_evaluacion_ia = c.id_evaluacion_vigente
            WHERE p.id_postulante = ?
        ";

        $bindings = [$idPostulante];
        if ($idPostulacion !== null) {
            $sql .= ' AND p.id_postulacion = ?';
            $bindings[] = $idPostulacion;
        }
        $sql .= ' ORDER BY p.fecha_postulacion DESC, p.id_postulacion DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        return array_map(function ($row) {
            $item = (array) $row;
            $item['cv_disponible'] = $item['ruta_archivo'] !== null
                && $this->cvStorage->resolvePath($item['ruta_archivo']) !== null;
            unset($item['ruta_archivo']);
            return $item;
        }, DB::select($sql, $bindings));
    }
}
