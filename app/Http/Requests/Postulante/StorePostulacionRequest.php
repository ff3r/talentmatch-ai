<?php

namespace App\Http\Requests\Postulante;

use Illuminate\Foundation\Http\FormRequest;

class StorePostulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('moneda_pretension'))) {
            $this->merge(['moneda_pretension' => strtoupper(trim($this->input('moneda_pretension')))]);
        }
        if ($this->input('pretension_salarial') === '') {
            $this->merge(['pretension_salarial' => null]);
        }
        if ($this->input('moneda_pretension') === '') {
            $this->merge(['moneda_pretension' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'id_oferta_laboral' => ['required', 'integer', 'min:1'],
            'id_curriculum_esperado' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'pretension_salarial' => ['nullable', 'regex:/^[0-9]{1,10}(\.[0-9]{1,2})?$/D'],
            'moneda_pretension' => ['nullable', 'required_with:pretension_salarial', 'regex:/^[A-Z]{3}$/D'],
            'disponibilidad' => ['nullable', 'string', 'max:100'],
            'mensaje' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'pretension_salarial.regex' => 'Ingresa un importe válido.',
            'moneda_pretension.required_with' => 'Ingresa un código de moneda de tres letras.',
            'moneda_pretension.regex' => 'Ingresa un código de moneda de tres letras.',
        ];
    }
}
