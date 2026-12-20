<?php

namespace App\Http\Requests\Empresa;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('password_actual')) {
            return;
        }

        $this->merge([
            'razon_social' => is_string($this->input('razon_social')) ? trim($this->input('razon_social')) : $this->input('razon_social'),
            'ubicacion_sede' => is_string($this->input('ubicacion_sede')) ? trim($this->input('ubicacion_sede')) : $this->input('ubicacion_sede'),
            'sector_industrial' => is_string($this->input('sector_industrial')) ? trim($this->input('sector_industrial')) : $this->input('sector_industrial'),
            'sitio_web' => is_string($this->input('sitio_web')) ? trim($this->input('sitio_web')) : $this->input('sitio_web'),
            'telefono' => is_string($this->input('telefono')) ? trim($this->input('telefono')) : $this->input('telefono'),
        ]);
    }

    public function rules(): array
    {
        if ($this->has('password_actual')) {
            return [
                'password_actual' => ['required', 'string'],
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
            ];
        }

        return [
            'razon_social' => ['required', 'string', 'max:150'],
            'ubicacion_sede' => ['required', 'string', 'max:150'],
            'sector_industrial' => ['nullable', 'string', 'max:100'],
            'sitio_web' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                    if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                        $fail('Ingresa un sitio web con HTTP o HTTPS.');
                    }
                },
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
        ];
    }
}
