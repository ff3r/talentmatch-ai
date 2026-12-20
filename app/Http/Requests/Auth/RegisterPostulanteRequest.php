<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterPostulanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'nombres' => is_string($this->input('nombres')) ? trim($this->input('nombres')) : $this->input('nombres'),
            'apellidos' => is_string($this->input('apellidos')) ? trim($this->input('apellidos')) : $this->input('apellidos'),
            'numero_documento' => is_string($this->input('numero_documento')) ? trim($this->input('numero_documento')) : $this->input('numero_documento'),
            'puesto_deseado' => is_string($this->input('puesto_deseado')) ? trim($this->input('puesto_deseado')) : $this->input('puesto_deseado'),
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (!is_string($value) || mb_strlen($value) < 8 || strlen($value) > 72
                        || str_contains($value, "\0") || !preg_match('/\p{L}/u', $value) || !preg_match('/[0-9]/', $value)) {
                        $fail('Usa al menos 8 caracteres con letras y números, hasta 72 bytes.');
                    }
                },
            ],
            'numero_documento' => ['required', 'string', 'regex:/^[0-9]{8}$/D'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $completo = trim((string) $this->input('nombres') . ' ' . (string) $value);
                    if (mb_strlen($completo) > 150) {
                        $fail('El nombre completo debe tener como máximo 150 caracteres.');
                    }
                },
            ],
            'puesto_deseado' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Ingresa un correo válido.',
            'numero_documento.regex' => 'El DNI debe tener 8 dígitos.',
        ];
    }
}
