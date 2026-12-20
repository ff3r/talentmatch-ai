<?php

namespace App\Jobs;

use App\Models\Postulacion;
use App\Services\AI\MatchingOrchestratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class EvaluatePostulacionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public int $timeout = 90;

    public function __construct(
        public readonly int $idPostulacion,
        public readonly ?string $enfoque = null
    ) {}

    public function handle(MatchingOrchestratorService $orchestrator): void
    {
        $postulacion = Postulacion::query()
            ->with(['oferta', 'postulante', 'curriculum'])
            ->find($this->idPostulacion);

        if (!$postulacion || !$postulacion->oferta || !$postulacion->postulante) {
            return;
        }

        if ($postulacion->estado === 'retirada') {
            return;
        }

        try {
            $orchestrator->evaluateAndPersist(
                $postulacion->oferta,
                $postulacion->postulante,
                $postulacion->curriculum,
                $this->enfoque
            );
        } catch (Throwable $e) {
            Log::error("Error al evaluar postulacion {$this->idPostulacion}: " . $e->getMessage());
            throw $e;
        }
    }
}
