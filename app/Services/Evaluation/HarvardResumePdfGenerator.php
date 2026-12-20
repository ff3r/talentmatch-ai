<?php

namespace App\Services\Evaluation;

use RuntimeException;

class HarvardResumePdfGenerator
{
    private const PAGE_WIDTH = 612;
    private const PAGE_HEIGHT = 792;
    private const MARGIN_X = 54;
    private const MARGIN_TOP = 54;
    private const MARGIN_BOTTOM = 52;

    public function generateToFile(array $resume, string $absolutePath): int
    {
        $dir = dirname($absolutePath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio destino para PDF: {$dir}");
        }

        $pdfBytes = $this->render($resume);
        if (file_put_contents($absolutePath, $pdfBytes) === false) {
            throw new RuntimeException("No se pudo escribir el archivo PDF: {$absolutePath}");
        }

        return strlen($pdfBytes);
    }

    public function render(array $resume): string
    {
        $pages = [[]];
        $pageIdx = 0;
        $y = self::PAGE_HEIGHT - self::MARGIN_TOP;

        $ensureSpace = function (float $needed) use (&$pages, &$pageIdx, &$y): void {
            if ($y - $needed < self::MARGIN_BOTTOM) {
                $pages[] = [];
                $pageIdx++;
                $y = self::PAGE_HEIGHT - self::MARGIN_TOP;
            }
        };

        $addText = function (string $text, string $font, float $size, float $x, float $lineHeight) use (&$pages, &$pageIdx, &$y, $ensureSpace): void {
            $ensureSpace($lineHeight);
            $encoded = $this->escapePdfText($text);
            $yFmt = number_format($y, 2, '.', '');
            $xFmt = number_format($x, 2, '.', '');
            $sFmt = number_format($size, 1, '.', '');
            $pages[$pageIdx][] = "BT /{$font} {$sFmt} Tf 1 0 0 1 {$xFmt} {$yFmt} Tm ({$encoded}) Tj ET";
            $y -= $lineHeight;
        };

        $addCentered = function (string $text, string $font, float $size, float $lineHeight) use ($addText): void {
            $approxWidth = mb_strlen($text) * ($size * 0.48);
            $x = max(self::MARGIN_X, (self::PAGE_WIDTH - $approxWidth) / 2);
            $addText($text, $font, $size, $x, $lineHeight);
        };

        $addSectionHeading = function (string $title) use (&$pages, &$pageIdx, &$y, $ensureSpace, $addText): void {
            $y -= 6;
            $ensureSpace(26);
            $addText(mb_strtoupper($title, 'UTF-8'), 'F2', 10.5, self::MARGIN_X, 13);
            $lineY = number_format($y + 8, 2, '.', '');
            $x1 = number_format(self::MARGIN_X, 2, '.', '');
            $x2 = number_format(self::PAGE_WIDTH - self::MARGIN_X, 2, '.', '');
            $pages[$pageIdx][] = "0.6 w {$x1} {$lineY} m {$x2} {$lineY} l S";
            $y -= 4;
        };

        $addWrapped = function (string $text, string $font, float $size, float $x, float $lineHeight, int $maxChars) use ($addText): void {
            foreach ($this->wrapText($text, $maxChars) as $line) {
                $addText($line, $font, $size, $x, $lineHeight);
            }
        };

        // encabezado estilo harvard ats centrado en una sola columna
        $addCentered((string) ($resume['nombre'] ?? 'Candidato'), 'F2', 16.0, 20);
        if (!empty($resume['titular'])) {
            $addCentered((string) $resume['titular'], 'F1', 10.5, 14);
        }
        $contacto = implode('  |  ', array_filter([
            $resume['ubicacion'] ?? null,
            $resume['email'] ?? null,
            $resume['telefono'] ?? null,
            $resume['linkedin'] ?? null,
        ]));
        if ($contacto !== '') {
            $addCentered($contacto, 'F1', 9.0, 14);
        }

        // perfil profesional
        if (!empty($resume['resumen'])) {
            $addSectionHeading('Perfil Profesional');
            $addWrapped((string) $resume['resumen'], 'F1', 9.8, self::MARGIN_X, 13, 92);
        }

        // experiencia laboral con fechas y logros cuantificados
        if (!empty($resume['experiencias'])) {
            $addSectionHeading('Experiencia Profesional');
            foreach ($resume['experiencias'] as $exp) {
                $ensureSpace(34);
                $cabecera = trim(($exp['cargo'] ?? '') . ' - ' . ($exp['empresa'] ?? ''));
                $periodo = trim((string) ($exp['periodo'] ?? ''));
                $linea = $periodo !== '' ? "{$cabecera} ({$periodo})" : $cabecera;
                $addWrapped($linea, 'F2', 10.0, self::MARGIN_X, 13.5, 86);

                foreach ($exp['logros'] ?? [] as $logro) {
                    $addWrapped('- ' . (string) $logro, 'F1', 9.5, self::MARGIN_X + 10, 12.8, 86);
                }
                $y -= 4;
            }
        }

        // formacion academica
        if (!empty($resume['formaciones'])) {
            $addSectionHeading('Formación Académica');
            foreach ($resume['formaciones'] as $form) {
                $linea = trim(($form['grado'] ?? '') . ' | ' . ($form['institucion'] ?? '') . ' (' . ($form['periodo'] ?? '') . ')');
                $addWrapped($linea, 'F2', 9.8, self::MARGIN_X, 13, 88);
                if (!empty($form['detalle'])) {
                    $addWrapped((string) $form['detalle'], 'F1', 9.3, self::MARGIN_X + 10, 12.5, 86);
                }
            }
        }

        // habilidades tecnicas y competencias
        if (!empty($resume['habilidades'])) {
            $addSectionHeading('Habilidades y Herramientas');
            foreach ($resume['habilidades'] as $grupo => $lista) {
                $texto = is_string($grupo) ? "{$grupo}: {$lista}" : (string) $lista;
                $addWrapped($texto, 'F1', 9.5, self::MARGIN_X, 13, 92);
            }
        }

        // proyectos y certificaciones
        if (!empty($resume['proyectos'])) {
            $addSectionHeading('Proyectos Destacados');
            foreach ($resume['proyectos'] as $proy) {
                $addWrapped((string) ($proy['nombre'] ?? ''), 'F2', 9.6, self::MARGIN_X, 13, 88);
                if (!empty($proy['descripcion'])) {
                    $addWrapped((string) $proy['descripcion'], 'F1', 9.3, self::MARGIN_X + 10, 12.5, 86);
                }
            }
        }

        if (!empty($resume['certificaciones'])) {
            $addSectionHeading('Certificaciones');
            foreach ($resume['certificaciones'] as $cert) {
                $addWrapped('- ' . (string) $cert, 'F1', 9.4, self::MARGIN_X + 6, 12.5, 88);
            }
        }

        if (!empty($resume['idiomas'])) {
            $addSectionHeading('Idiomas');
            $addWrapped(implode(' | ', $resume['idiomas']), 'F1', 9.5, self::MARGIN_X, 13, 92);
        }

        return $this->assemblePdf($pages);
    }

    private function assemblePdf(array $pages): string
    {
        $objects = [];

        // 1 = catalog, 2 = pages, 3 = font regular, 4 = font bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageRefs = [];
        $nextId = 5;

        foreach ($pages as $commands) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $stream = implode("\n", $commands) . "\n";

            $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Contents %d 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $pageRefs[] = "{$pageId} 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageRefs) . '] /Count ' . count($pageRefs) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        $maxId = max(array_keys($objects));

        for ($id = 1; $id <= $maxId; $id++) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$objects[$id]}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function wrapText(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return [];
        }

        $lines = [];
        $current = '';

        foreach ($words as $word) {
            if ($current === '') {
                $current = $word;
                continue;
            }
            if (mb_strlen($current . ' ' . $word, 'UTF-8') <= $maxChars) {
                $current .= ' ' . $word;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function escapePdfText(string $utf8): string
    {
        $clean = str_replace(["\r", "\n", "\t"], ' ', $utf8);
        $winAnsi = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $clean);
        if ($winAnsi === false) {
            $winAnsi = preg_replace('/[^\x20-\x7E]/', ' ', $clean) ?? $clean;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $winAnsi);
    }
}
