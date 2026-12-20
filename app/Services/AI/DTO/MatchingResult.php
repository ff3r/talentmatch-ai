<?php

namespace App\Services\AI\DTO;

readonly class MatchingResult
{
    public function __construct(
        public string $enfoque,
        public float $puntajeMatching,
        public string $clasificacion,
        public array $obligatoriosFaltantes,
        public array $detalles,
        public string $justificacionSemantica,
        public string $modelo,
        public array $traza,
        public array $fortalezas = [],
        public array $brechas = [],
    ) {}

    public function toArray(): array
    {
        return [
            'enfoque' => $this->enfoque,
            'puntaje_matching' => $this->puntajeMatching,
            'clasificacion' => $this->clasificacion,
            'obligatorios_faltantes' => $this->obligatoriosFaltantes,
            'detalles' => $this->detalles,
            'fortalezas' => $this->fortalezas,
            'brechas' => $this->brechas,
            'justificacion_semantica' => $this->justificacionSemantica,
            'modelo' => $this->modelo,
            'traza' => $this->traza,
        ];
    }
}
