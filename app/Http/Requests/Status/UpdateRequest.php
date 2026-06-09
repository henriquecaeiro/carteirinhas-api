<?php

namespace App\Http\Requests\Status;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação para atualização de Status.
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mescla o {id} da rota no payload.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id' => $this->route('id'),
        ]);
    }

    public function rules(): array
    {
        $id = (int) ($this->input('id') ?? 0);

        return [
            'id' => ['bail', 'required', 'integer', 'min:1'],
            'tipo' => ['bail', 'required', 'string', 'max:191', 'unique:status,tipo,'.$id],
        ];
    }

    public function attributes(): array
    {
        return [
            'id' => 'ID do status',
            'tipo' => 'tipo do status',
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'O :attribute é obrigatório.',
            'id.integer' => 'O :attribute deve ser numérico.',
            'id.min' => 'O :attribute deve ser maior ou igual a 1.',
            'tipo.required' => 'O :attribute é obrigatório.',
            'tipo.unique' => 'Já existe um status com este :attribute.',
        ];
    }
}
