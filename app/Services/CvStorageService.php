<?php

namespace App\Services;

use App\Models\Curriculum;
use App\Models\ParametroSistema;
use finfo;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class CvStorageService
{
    public function directory(): string
    {
        $dir = storage_path('app/private/cv');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public function validateUpload(UploadedFile $file): array
    {
        $settings = ParametroSistema::query()
            ->whereIn('clave', ['formato_pdf', 'max_file_size_mb'])
            ->pluck('valor', 'clave');

        if (($settings['formato_pdf'] ?? '') !== '1') {
            throw new RuntimeException('La carga de PDF está deshabilitada.', 403);
        }

        $maxMb = filter_var($settings['max_file_size_mb'] ?? null, FILTER_VALIDATE_FLOAT);
        if (!$maxMb || $maxMb <= 0) {
            throw new RuntimeException('La carga de CV no está disponible.', 503);
        }

        if (!$file->isValid()) {
            throw new RuntimeException('Selecciona un PDF que no supere el límite de carga.', 422);
        }

        $realPath = $file->getRealPath();
        $size = $realPath ? @filesize($realPath) : false;
        if (!$realPath || !$size || $size > $maxMb * 1048576) {
            throw new RuntimeException('El archivo supera el tamaño permitido o está vacío.', 422);
        }

        $original = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($realPath);
        $header = @file_get_contents($realPath, false, null, 0, 5);

        // valida extension, mime real y cabecera magica pdf para bloquear archivos disfrazados
        if ($extension !== 'pdf' || $mime !== 'application/pdf' || $header !== '%PDF-') {
            throw new RuntimeException('El archivo debe ser un PDF válido.', 422);
        }

        $original = preg_replace('/[\p{Cc}\p{Cf}]/u', '', $original) ?: 'curriculum.pdf';
        if (mb_strlen($original) > 255) {
            $original = mb_substr(pathinfo($original, PATHINFO_FILENAME), 0, 251) . '.pdf';
        }

        return [
            'nombre_archivo' => $original,
            'tamano_bytes' => (int) $size,
            'tipo_mime' => 'application/pdf',
        ];
    }

    public function storePrivatePdf(UploadedFile $file): array
    {
        $filename = bin2hex(random_bytes(16)) . '.pdf';
        $directory = $this->directory();
        $file->move($directory, $filename);

        return [
            'ruta_archivo' => 'storage/app/private/cv/' . $filename,
            'absolute_path' => $directory . DIRECTORY_SEPARATOR . $filename,
        ];
    }

    public function resolvePath(string $storedPath): ?string
    {
        if (!preg_match('~\A(?:(?:storage/app/private/cv|storage/cv|privado/cv)/)?([a-z0-9_.-]{1,128}\.pdf)\z~i', $storedPath, $match)) {
            return null;
        }

        $filename = $match[1];
        $candidates = [
            storage_path('app/private/cv'),
            storage_path('cv'),
        ];

        foreach ($candidates as $dir) {
            $realDir = realpath($dir);
            if (!$realDir) {
                continue;
            }
            $candidate = $realDir . DIRECTORY_SEPARATOR . $filename;
            $resolved = realpath($candidate);
            if ($resolved && dirname($resolved) === $realDir && !is_link($candidate) && is_file($resolved) && is_readable($resolved)) {
                return $resolved;
            }
        }

        return null;
    }

    public function deleteIfExists(?string $absolutePath): void
    {
        if ($absolutePath && is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }

    public function versionsForPostulante(int $idPostulante): array
    {
        return Curriculum::query()
            ->where('id_postulante', $idPostulante)
            ->orderByDesc('es_actual')
            ->orderByDesc('fecha_carga')
            ->orderByDesc('id_curriculum')
            ->get()
            ->map(function (Curriculum $cv) {
                return [
                    'id_curriculum' => (int) $cv->id_curriculum,
                    'nombre_archivo' => $cv->nombre_archivo,
                    'tamano_bytes' => (int) $cv->tamano_bytes,
                    'fecha_carga' => $cv->fecha_carga?->format('Y-m-d H:i:s'),
                    'es_actual' => (bool) $cv->es_actual,
                    'disponible' => $this->resolvePath($cv->ruta_archivo) !== null,
                    'estado_extraccion' => $cv->estado_extraccion ?? 'pendiente',
                    'extraccion_error' => $cv->extraccion_error,
                    'fecha_extraccion' => $cv->fecha_extraccion?->format('Y-m-d H:i:s'),
                    'tiene_texto_extraido' => trim((string) $cv->texto_extraido) !== '',
                ];
            })
            ->all();
    }
}
