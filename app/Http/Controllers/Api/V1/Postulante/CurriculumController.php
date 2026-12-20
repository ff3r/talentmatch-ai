<?php

namespace App\Http\Controllers\Api\V1\Postulante;

use App\Http\Controllers\Controller;
use App\Http\Requests\Postulante\UploadCvRequest;
use App\Models\Coincidencia;
use App\Models\Curriculum;
use App\Models\ParametroSistema;
use App\Models\Postulante;
use App\Services\CvPdfExtractorService;
use App\Services\CvStorageService;
use App\Services\ProfileMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * @group Postulante
 */
class CurriculumController extends Controller
{
    public function __construct(
        private readonly CvStorageService $cvStorage,
        private readonly CvPdfExtractorService $pdfExtractor,
        private readonly ProfileMetricsService $metricsService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;

        return response()->json([
            'success' => true,
            'message' => 'Operación exitosa',
            'data' => $this->cvStorage->versionsForPostulante($idPostulante),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function store(UploadCvRequest $request): JsonResponse
    {
        $idPostulante = (int) $request->user()->postulante->id_postulante;
        $savedPath = null;

        try {
            $meta = $this->cvStorage->validateUpload($request->file('cv'));
            $stored = $this->cvStorage->storePrivatePdf($request->file('cv'));
            $savedPath = $stored['absolute_path'];

            $parserActivo = (string) (ParametroSistema::query()->where('clave', 'ocr_parser_cv')->value('valor') ?? '1') === '1';
            $extraction = $parserActivo
                ? $this->pdfExtractor->extractFromFile($savedPath)
                : [
                    'texto_extraido' => null,
                    'estado_extraccion' => 'pendiente',
                    'extraccion_error' => 'Extracción automática de CV pausada por parámetro del sistema.',
                    'fecha_extraccion' => null,
                ];

            $result = DB::transaction(function () use ($idPostulante, $meta, $stored, $extraction) {
                Postulante::query()->where('id_postulante', $idPostulante)->lockForUpdate()->firstOrFail();

                Curriculum::query()
                    ->where('id_postulante', $idPostulante)
                    ->where('es_actual', true)
                    ->update(['es_actual' => false]);

                $cv = Curriculum::query()->create([
                    'id_postulante' => $idPostulante,
                    'nombre_archivo' => $meta['nombre_archivo'],
                    'ruta_archivo' => $stored['ruta_archivo'],
                    'tipo_mime' => $meta['tipo_mime'],
                    'tamano_bytes' => $meta['tamano_bytes'],
                    'es_actual' => true,
                    'texto_extraido' => $extraction['texto_extraido'],
                    'estado_extraccion' => $extraction['estado_extraccion'],
                    'extraccion_error' => $extraction['extraccion_error'],
                    'fecha_extraccion' => $extraction['fecha_extraccion'],
                ]);

                Coincidencia::query()
                    ->where('id_postulante', $idPostulante)
                    ->update(['requiere_recalculo' => 1]);

                $metrics = $this->metricsService->getProfileMetrics($idPostulante) ?? [];

                return [
                    'id_curriculum' => (int) $cv->id_curriculum,
                    'estado_extraccion' => $cv->estado_extraccion,
                    'extraccion_error' => $cv->extraccion_error,
                    'fecha_extraccion' => $extraction['fecha_extraccion'],
                    'tiene_texto_extraido' => trim((string) $cv->texto_extraido) !== '',
                    ...$metrics,
                ];
            });

            $savedPath = null;

            return response()->json([
                'success' => true,
                'message' => 'CV cargado.',
                'data' => $result,
                'timestamp' => now()->toIso8601String(),
            ], 201);
        } catch (RuntimeException $e) {
            $this->cvStorage->deleteIfExists($savedPath);
            $status = in_array($e->getCode(), [400, 403, 422, 503], true) ? $e->getCode() : 422;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], $status);
        } catch (Throwable $e) {
            $this->cvStorage->deleteIfExists($savedPath);
            throw $e;
        }
    }
}
