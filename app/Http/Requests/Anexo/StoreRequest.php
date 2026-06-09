<?php

namespace App\Http\Requests\Anexo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request de validação para armazenamento de um novo anexo.
 */
class StoreRequest extends FormRequest
{
    /**
     * Autoriza a execução do request (policies/middlewares podem refinar).
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'id' => $this->route('id'),
        ]);
    }

    /**
     * Regras de validação para criação de anexo.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['bail', 'required', 'integer', 'min:1'],
            'arquivo' => ['bail', 'required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'descricao' => ['bail', 'nullable', 'string', 'max:500'],
            'nome' => ['bail', 'required', 'string', 'max:255'],
            'tipo' => ['bail', 'required', 'string', Rule::in(['foto', 'termo'])],
        ];
    }

    /**
     * Mensagens personalizadas para as regras de validação.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'O :attribute é obrigatório.',
            'string' => 'O :attribute deve ser uma string.',
            'file' => 'O :attribute deve ser um arquivo.',
            'max' => 'O :attribute deve ter no máximo 10MB.',
        ];
    }
}
