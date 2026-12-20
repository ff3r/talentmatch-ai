<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class SaveOfertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $crear = $this->isMethod('post');

        return [
            'titulo_puesto' => [$crear ? 'required' : 'sometimes', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:15000'],
            'funciones' => ['nullable', 'string', 'max:15000'],
            'ubicacion' => ['nullable', 'string', 'max:150'],
            'beneficios' => ['nullable', 'string', 'max:15000'],
            'modalidad' => ['nullable', 'string', 'in:Remoto,Presencial,Hibrido'],
            'moneda_salario' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/D'],
            'fecha_vencimiento' => ['nullable', 'string', 'max:19'],
            'anos_experiencia_minima' => ['nullable', 'integer', 'min:0'],
            'anos_experiencia_maxima' => ['nullable', 'integer', 'min:0'],
            'salario_minimo' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/D'],
            'salario_maximo' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/D'],
            'salario_visible' => ['sometimes', 'in:0,1,true,false'],
            'estado' => ['sometimes', 'string', 'in:borrador,en_revision,activa,pausada,cerrada'],
            'id_area' => ['sometimes', 'nullable'],
            'id_nivel_formacion' => ['sometimes', 'nullable'],
            'requisitos' => ['sometimes', 'array', 'max:100'],
            'requisitos.*.id_catalogo_item' => ['required'],
            'requisitos.*.obligatorio' => ['sometimes', 'in:0,1,true,false'],
            'requisitos.*.nivel_requerido' => ['nullable', 'string', 'max:50'],
            'reclutadores' => ['sometimes', 'array'],
            'asignacion' => ['sometimes', 'array'],
            'asignacion.id_reclutador' => ['required_with:asignacion', 'integer', 'min:1'],
            'asignacion.agregar' => ['required_with:asignacion', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'modalidad.in' => 'Revisa las condiciones de la oferta.',
            'moneda_salario.regex' => 'Revisa las condiciones de la oferta.',
            'salario_minimo.regex' => 'Revisa el importe salarial.',
            'salario_maximo.regex' => 'Revisa el importe salarial.',
        ];
    }
}
