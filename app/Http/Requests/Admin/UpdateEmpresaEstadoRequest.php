<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpresaEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_empresa' => ['required', 'integer', 'min:1'],
            'estado_verificacion' => ['nullable', 'string', 'in:pendiente,verificada'],
            'observacion_verificacion' => ['nullable', 'string', 'max:1000'],
            'suspendida' => ['nullable', 'boolean'],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $tieneVerificacion = $this->filled('estado_verificacion');
            $tieneSuspension = $this->has('suspendida') && $this->input('suspendida') !== null && $this->input('suspendida') !== '';

            // verificacion de ruc y suspension operativa se gestionan en operaciones separadas
            if ($tieneVerificacion === $tieneSuspension) {
                $validator->errors()->add(
                    'operacion',
                    'Indica una operación válida de verificación o suspensión.'
                );
            }
        });
    }
}
