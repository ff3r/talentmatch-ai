<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ActivateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'token' => is_string($this->input('token')) ? trim($this->input('token')) : $this->input('token'),
        ];

        if (is_string($this->input('numero_documento'))) {
            $payload['numero_documento'] = trim($this->input('numero_documento'));
        }
        if (is_string($this->input('nombres'))) {
            $payload['nombres'] = trim($this->input('nombres'));
        }
        if (is_string($this->input('apellidos'))) {
            $payload['apellidos'] = trim($this->input('apellidos'));
        }

        $this->merge($payload);
    }

    public function rules(): array
    {
        $esConsulta = $this->input('consultar') === true;

        $rules = [
            'email' => ['required', 'string', 'email', 'max:150'],
            'token' => ['required', 'string', 'max:255'],
            'consultar' => ['sometimes', 'boolean'],
        ];

        if (!$esConsulta) {
            $rules['numero_documento'] = ['required', 'string', 'regex:/^[0-9]{8}$/D'];
            $rules['password'] = [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (!is_string($value) || mb_strlen($value) < 8 || strlen($value) > 72
                        || str_contains($value, "\0") || !preg_match('/\p{L}/u', $value) || !preg_match('/[0-9]/', $value)) {
                        $fail('Usa al menos 8 caracteres con letras y números, hasta 72 bytes.');
                    }
                },
            ];

            if ($this->has('nombres') || $this->has('apellidos')) {
                $rules['nombres'] = ['required', 'string', 'max:100'];
                $rules['apellidos'] = [
                    'required',
                    'string',
                    'max:100',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        $completo = trim((string) $this->input('nombres') . ' ' . (string) $value);
                        if (mb_strlen($completo) > 150) {
                            $fail('Revisa la longitud de tus nombres y apellidos.');
                        }
                    },
                ];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Ingresa un correo válido.',
            'numero_documento.regex' => 'El DNI debe tener 8 dígitos.',
        ];
    }
}
