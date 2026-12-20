<?php

namespace App\Http\Requests\Reclutador;

use App\Services\ReclutadorSelectionService;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostulacionEtapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_postulacion' => ['required', 'integer', 'min:1'],
            'estado' => ['required', 'string', 'in:' . implode(',', ReclutadorSelectionService::ETAPAS_SELECCION)],
            'nota' => ['nullable', 'string', 'max:5000'],
            'visible_postulante' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'estado.in' => 'Etapa no válida.',
        ];
    }
}
