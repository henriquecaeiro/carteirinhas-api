<?php

namespace App\Http\Requests\CadastroExterno;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de exibição de um cadastro externo.
 *
 * Define as regras de validação para o CPF e um flag opcional para incluir
 * recusas na consulta.
 */
class ShowRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autorização coarse-grained.
     * Middlewares/policies podem refinar o acesso.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Valida os parâmetros de consulta para exibir um cadastro externo.
     *
     * Regras:
     * - cpf: obrigatório; aceita com ou sem máscara
     *   (ex.: 00000000000 ou 000.000.000-00)
     * - include_recusas: opcional; booleano (0/1, true/false, on/off)
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cpf' => [
                'bail',
                'required',
                'string',
                // aceita 11 dígitos OU formato 000.000.000-00
                'regex:/^(?:\d{11}|\d{3}\.\d{3}\.\d{3}\-\d{2})$/',
            ],
            'include_recusas' => ['bail', 'nullable', 'boolean'],
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Nomes legíveis dos atributos (usados nas mensagens).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cpf' => 'CPF',
            'include_recusas' => 'incluir recusas',
        ];
    }

    /**
     * Retorna mensagens de erro personalizadas para as regras de validação.
     *
     * Mensagens de erro personalizadas.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cpf.required' => 'O :attribute é obrigatório.',
            'cpf.string' => 'O :attribute deve ser um texto.',
            'cpf.regex' => 'O :attribute deve estar no formato 00000000000 ou 000.000.000-00.',
            'include_recusas.boolean' => 'O campo :attribute deve ser verdadeiro ou falso.',
        ];
    }
}
