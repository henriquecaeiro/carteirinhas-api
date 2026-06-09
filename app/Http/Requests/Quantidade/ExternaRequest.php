<?php

namespace App\Http\Requests\Quantidade;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação para contagem de cadastros externos.
 *
 * Parâmetros opcionais:
 * - start, end (Y-m-d) para filtrar por intervalo de criação.
 * - uf (int) para filtrar por estado.
 */
class ExternaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start' => ['bail', 'nullable', 'date_format:Y-m-d'],
            'end' => ['bail', 'nullable', 'date_format:Y-m-d'],
            'uf' => ['bail', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'start' => 'data inicial',
            'end' => 'data final',
            'uf' => 'UF',
        ];
    }

    public function messages(): array
    {
        return [
            'start.date_format' => 'A :attribute deve estar no formato Y-m-d.',
            'end.date_format' => 'A :attribute deve estar no formato Y-m-d.',
            'uf.integer' => 'A :attribute deve ser numérica.',
            'uf.min' => 'A :attribute deve ser maior ou igual a 1.',
        ];
    }
}
