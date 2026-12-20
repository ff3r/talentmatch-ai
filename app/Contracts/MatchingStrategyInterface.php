<?php

namespace App\Contracts;

use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\Postulante;
use App\Services\AI\DTO\MatchingResult;

interface MatchingStrategyInterface
{
    public function getEnfoque(): string;

    public function evaluate(
        OfertaLaboral $oferta,
        Postulante $postulante,
        ?Curriculum $curriculum,
        array $parametros
    ): MatchingResult;
}
