<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParametrosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parametros' => ['required', 'array', 'min:1'],
            'motivo' => ['required', 'string', 'max:2000'],
        ];
    }
}
