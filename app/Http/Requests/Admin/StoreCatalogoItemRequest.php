<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCatalogoItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categoria' => ['required', 'string', 'in:area,habilidad,tecnologia,idioma,formacion,certificacion'],
            'codigo' => ['nullable', 'string', 'max:30'],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'origen' => ['nullable', 'string', 'in:sistema,usuario'],
            'estado' => ['nullable', 'string', 'in:activo,inactivo,pendiente_revision'],
        ];
    }
}
