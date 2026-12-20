<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Throwable;

class CvPdfExtractorService
{
    private const MAX_TEXT_LENGTH = 120000;

    public function extractFromFile(string $absolutePath): array
    {
        $fechaExtraccion = now('UTC')->format('Y-m-d H:i:s');

        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            return [
                'texto_extraido' => null,
                'estado_extraccion' => 'error',
                'extraccion_error' => 'No se pudo acceder al archivo PDF para lectura.',
                'fecha_extraccion' => $fechaExtraccion,
            ];
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($absolutePath);
            $rawText = (string) $pdf->getText();
            $cleanText = $this->cleanText($rawText);

            if ($cleanText === '') {
                return [
                    'texto_extraido' => null,
                    'estado_extraccion' => 'sin_texto',
                    'extraccion_error' => 'El PDF no contiene capa de texto seleccionable.',
                    'fecha_extraccion' => $fechaExtraccion,
                ];
            }

            return [
                'texto_extraido' => $cleanText,
                'estado_extraccion' => 'procesado',
                'extraccion_error' => null,
                'fecha_extraccion' => $fechaExtraccion,
            ];
        } catch (Throwable $e) {
            return [
                'texto_extraido' => null,
                'estado_extraccion' => 'error',
                'extraccion_error' => mb_substr('Error al leer PDF: ' . $e->getMessage(), 0, 500),
                'fecha_extraccion' => $fechaExtraccion,
            ];
        }
    }

    public function cleanText(string $text): string
    {
        // elimina caracteres de control no imprimibles conservando saltos de linea y tabulaciones
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $normalized = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/[ \t]+/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace("/\n{3,}/", "\n\n", $normalized) ?? $normalized;
        $normalized = trim($normalized);

        if (mb_strlen($normalized) > self::MAX_TEXT_LENGTH) {
            $normalized = mb_substr($normalized, 0, self::MAX_TEXT_LENGTH);
        }

        return $normalized;
    }
}
