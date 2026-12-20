<?php

namespace App\Http\Requests\Reclutador;

use Illuminate\Foundation\Http\FormRequest;

class StoreMensajeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'asunto' => is_string($this->input('asunto')) ? trim($this->input('asunto')) : $this->input('asunto'),
            'contenido' => is_string($this->input('contenido')) ? trim($this->input('contenido')) : $this->input('contenido'),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_postulacion' => ['required', 'integer', 'min:1'],
            'asunto' => ['required', 'string', 'max:200'],
            'contenido' => ['required', 'string', 'max:10000'],
        ];
    }
}
