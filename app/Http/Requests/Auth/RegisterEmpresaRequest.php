<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'razon_social' => is_string($this->input('razon_social')) ? trim($this->input('razon_social')) : $this->input('razon_social'),
            'ubicacion_sede' => is_string($this->input('ubicacion_sede')) ? trim($this->input('ubicacion_sede')) : $this->input('ubicacion_sede'),
            'sector_industrial' => is_string($this->input('sector_industrial')) ? trim($this->input('sector_industrial')) : $this->input('sector_industrial'),
            'ruc' => is_string($this->input('ruc')) ? trim($this->input('ruc')) : $this->input('ruc'),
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
            'razon_social' => ['required', 'string', 'max:150'],
            'ubicacion_sede' => ['required', 'string', 'max:150'],
            'sector_industrial' => ['nullable', 'string', 'max:100'],
            'ruc' => ['required', 'string', 'regex:/^[0-9]{11}$/D'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Ingresa un correo válido.',
            'ruc.regex' => 'El RUC debe tener 11 dígitos.',
        ];
    }
}
