<?php

namespace App\Http\Requests\Postulante;

use Illuminate\Foundation\Http\FormRequest;

class UploadCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cv' => ['required', 'file'],
        ];
    }

    public function messages(): array
    {
        return [
            'cv.required' => 'Selecciona un archivo PDF para cargar.',
            'cv.file' => 'El archivo enviado no es válido.',
        ];
    }
}
