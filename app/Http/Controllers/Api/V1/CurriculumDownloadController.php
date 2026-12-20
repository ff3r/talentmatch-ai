<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Curriculum;
use App\Services\CvStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * @group Curriculums (CV)
 */
class CurriculumDownloadController extends Controller
{
    public function __construct(
        private readonly CvStorageService $cvStorage
    ) {}

    public function __invoke(int $curriculum): BinaryFileResponse|JsonResponse
    {
        $model = Curriculum::query()->find($curriculum);
        if (!$model) {
            return response()->json([
                'success' => false,
                'message' => 'CV no disponible.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 404);
        }

        Gate::authorize('download', $model);

        $filePath = $this->cvStorage->resolvePath($model->ruta_archivo);
        if (!$filePath) {
            return response()->json([
                'success' => false,
                'message' => 'El archivo no está disponible.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 404);
        }

        return response()->download($filePath, $model->nombre_archivo ?: 'curriculum.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
