<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReclutadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cargo_empresa' => is_string($this->input('cargo_empresa')) ? trim($this->input('cargo_empresa')) : $this->input('cargo_empresa'),
            'area_departamento' => is_string($this->input('area_departamento')) ? trim($this->input('area_departamento')) : $this->input('area_departamento'),
        ]);
    }

    public function rules(): array
    {
        return [
            'cargo_empresa' => ['required', 'string', 'max:100'],
            'area_departamento' => ['nullable', 'string', 'max:100'],
        ];
    }
}
