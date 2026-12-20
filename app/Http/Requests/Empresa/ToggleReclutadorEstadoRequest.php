<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class ToggleReclutadorEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('estado'))) {
            $this->merge(['estado' => trim($this->input('estado'))]);
        }
    }

    public function rules(): array
    {
        return [
            'id_usuario' => ['required', 'integer', 'min:1'],
            'estado' => ['required', 'string', 'in:activo,inactivo'],
        ];
    }
}
