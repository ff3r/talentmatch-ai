<?php

namespace App\Http\Requests\Reclutador;

use App\Services\AI\MatchingOrchestratorService;
use Illuminate\Foundation\Http\FormRequest;

class EvaluarMatchingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $oferta = $this->input('id_oferta_laboral') ?? $this->input('id_oferta');
        $estrategia = $this->input('estrategia') ?? $this->input('enfoque');

        $merged = [];
        if ($oferta !== null) {
            $merged['id_oferta_laboral'] = $oferta;
        }
        if (is_string($estrategia)) {
            $merged['estrategia'] = trim($estrategia) !== '' ? trim($estrategia) : null;
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'id_oferta_laboral' => ['required', 'integer', 'min:1'],
            'id_postulante' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'ambito' => ['sometimes', 'nullable', 'string', 'in:talentos,postulados'],
            'estrategia' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', MatchingOrchestratorService::ENFOQUES)],
        ];
    }
}
