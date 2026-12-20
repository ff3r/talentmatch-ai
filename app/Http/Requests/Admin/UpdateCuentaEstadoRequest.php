<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCuentaEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_usuario' => ['required', 'integer', 'min:1'],
            'estado' => ['required', 'string', 'in:activo,inactivo'],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
