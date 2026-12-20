<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class EjecutarExperimentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_oferta_laboral' => ['nullable', 'integer', 'min:1'],
            'enfoques' => ['nullable', 'array', 'min:1'],
            'enfoques.*' => ['string', 'in:baseline_keywords,semantic_embeddings,hybrid_llm'],
            'delay_ms' => ['nullable', 'integer', 'min:0', 'max:15000'],
            'resume' => ['nullable', 'boolean'],
            'no_cache' => ['nullable', 'boolean'],
        ];
    }
}
