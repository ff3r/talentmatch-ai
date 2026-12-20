<?php

namespace App\Http\Requests\Reclutador;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEntrevistaEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_postulacion' => ['required', 'integer', 'min:1'],
            'id_entrevista' => ['required', 'integer', 'min:1'],
            'estado' => ['required', 'string', 'in:programada,realizada,cancelada'],
        ];
    }

    public function messages(): array
    {
        return [
            'estado.in' => 'Estado de entrevista no válido.',
        ];
    }
}
