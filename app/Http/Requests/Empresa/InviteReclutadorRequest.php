<?php

namespace App\Http\Requests\Empresa;

use Illuminate\Foundation\Http\FormRequest;

class InviteReclutadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombres' => is_string($this->input('nombres')) ? trim($this->input('nombres')) : $this->input('nombres'),
            'apellidos' => is_string($this->input('apellidos')) ? trim($this->input('apellidos')) : $this->input('apellidos'),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'cargo' => is_string($this->input('cargo')) && trim($this->input('cargo')) !== ''
                ? trim($this->input('cargo'))
                : 'Reclutador',
        ]);
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $completo = trim((string) $this->input('nombres') . ' ' . (string) $value);
                    if (mb_strlen($completo) > 150) {
                        $fail('El nombre completo debe tener como máximo 150 caracteres.');
                    }
                },
            ],
            'email' => ['required', 'string', 'email', 'max:150'],
            'cargo' => ['required', 'string', 'max:100'],
        ];
    }
}
