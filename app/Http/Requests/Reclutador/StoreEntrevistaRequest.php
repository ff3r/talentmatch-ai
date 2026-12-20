<?php

namespace App\Http\Requests\Reclutador;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;

class StoreEntrevistaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'fecha_hora' => is_string($this->input('fecha_hora')) ? trim($this->input('fecha_hora')) : $this->input('fecha_hora'),
            'enlace' => is_string($this->input('enlace')) ? trim($this->input('enlace')) : $this->input('enlace'),
            'mensaje' => is_string($this->input('mensaje')) ? trim($this->input('mensaje')) : $this->input('mensaje'),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_postulacion' => ['required', 'integer', 'min:1'],
            'fecha_hora' => [
                'required',
                'string',
                'max:19',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $date = is_string($value)
                        ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'))
                        : false;
                    if (!$date || $date->format('Y-m-d H:i:s') !== $value || $date->getTimestamp() <= time()) {
                        $fail('Selecciona una fecha y hora futuras.');
                    }
                },
            ],
            'enlace' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                    if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                        $fail('Ingresa una URL HTTP o HTTPS válida.');
                    }
                },
            ],
            'mensaje' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
