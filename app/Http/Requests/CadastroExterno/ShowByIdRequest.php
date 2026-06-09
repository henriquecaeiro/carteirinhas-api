<?php

namespace App\Http\Requests\CadastroExterno;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de exibição de um cadastro externo por ID.
 *
 * Garante que o ID fornecido na rota seja um inteiro positivo e obrigatório.
 */
class ShowByIdRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autoriza a ação (policies/middlewares podem refinar).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara os dados para validação.
     *
     * Garante que o parâmetro de rota {id} participe da validação, mesclando-o
     * aos dados da requisição.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id' => $this->route('id'),
        ]);
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Regras:
     * - id obrigatório e inteiro positivo.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['bail', 'required', 'integer', 'min:1'],
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Rótulos legíveis.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id' => 'identificador',
        ];
    }

    /**
     * Retorna mensagens de erro personalizadas para as regras de validação.
     *
     * Mensagens customizadas (opcional).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'O :attribute é obrigatório.',
            'id.integer' => 'O :attribute deve ser um número inteiro.',
            'id.min' => 'O :attribute deve ser maior ou igual a 1.',
        ];
    }
}
