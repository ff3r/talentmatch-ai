<?php

namespace App\Http\Requests\Postulante;

use Illuminate\Foundation\Http\FormRequest;

class ToggleFavoritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_oferta_laboral' => ['required', 'integer', 'min:1'],
        ];
    }
}
