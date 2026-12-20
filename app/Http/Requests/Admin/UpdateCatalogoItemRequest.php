<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCatalogoItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'accion' => ['nullable', 'string', 'in:editar,aprobar,toggle,fusionar'],
            'id_catalogo_item' => ['nullable', 'integer', 'min:1'],
            'id_origen' => ['nullable', 'integer', 'min:1'],
            'id_destino' => ['nullable', 'integer', 'min:1'],
            'codigo' => ['nullable', 'string', 'max:30'],
            'nombre' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', 'string', 'in:activo,inactivo,pendiente_revision'],
        ];
    }
}
