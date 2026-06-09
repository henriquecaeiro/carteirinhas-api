<?php

namespace App\Http\Requests\Status;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação para exibir um Status por ID.
 */
class ShowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Traz o {id} da rota para o payload validado.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id' => $this->route('id'),
        ]);
    }

    public function rules(): array
    {
        return [
            'id' => ['bail', 'required', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id' => 'ID do status',
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'O :attribute é obrigatório.',
            'id.integer' => 'O :attribute deve ser numérico.',
            'id.min' => 'O :attribute deve ser maior ou igual a 1.',
        ];
    }
}
