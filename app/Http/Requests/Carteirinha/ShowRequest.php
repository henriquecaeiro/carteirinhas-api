<?php

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para exibir carteirinha a partir do ID ou CPF.
 */
class ShowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['bail', 'nullable', 'integer', 'exists:carteirinhas,id', 'required_without:cpf'],
            'cpf' => ['bail', 'nullable', 'string', 'digits:11', 'required_without:id'],
            'user_uuid' => ['bail', 'nullable', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute e obrigatorio.',
            'integer' => 'O campo :attribute deve ser um inteiro.',
            'uuid' => 'O campo :attribute deve ser um UUID valido.',
            'exists' => 'O campo :attribute deve referenciar uma carteirinha valida.',
            'digits' => 'O campo :attribute deve conter exatamente :digits digitos.',
            'id.required_without' => 'Informe o ID da carteirinha ou o CPF.',
            'cpf.required_without' => 'Informe o CPF ou o ID da carteirinha.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id' => 'carteirinha',
            'cpf' => 'CPF',
            'user_uuid' => 'usuario',
        ];
    }
}
