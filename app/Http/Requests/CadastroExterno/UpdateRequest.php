<?php

namespace App\Http\Requests\CadastroExterno;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de atualização parcial de um cadastro externo.
 *
 * Define as regras de validação para a atualização de um cadastro externo,
 * permitindo que apenas os campos presentes na requisição sejam validados e atualizados.
 * O CPF é obrigatório para identificar o registro a ser atualizado.
 */
class UpdateRequest extends FormRequest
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
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Valida atualização parcial identificada por CPF.
     * Observações:
     * - cpf é obrigatório (chave de busca).
     * - Demais campos são opcionais (parcial).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cpf' => ['bail', 'required', 'string', 'regex:/^(?:\d{11}|\d{3}\.\d{3}\.\d{3}\-\d{2})$/'],

            'nome' => ['bail', 'sometimes', 'string', 'max:255'],
            'email' => ['bail', 'sometimes', 'email', 'max:255'],
            'telefone' => ['bail', 'sometimes', 'string', 'max:30'],

            'uf_id' => ['bail', 'sometimes', 'integer', 'min:1'],
            'municipio_id' => ['bail', 'sometimes', 'integer', 'min:1'],
            'cargo' => ['bail', 'sometimes', 'integer', 'min:1'],
            'partido_id' => ['bail', 'sometimes', 'integer', 'min:1'],

            'nascimento' => ['bail', 'sometimes', 'date_format:d/m/Y'],

            'foto' => ['bail', 'sometimes', 'file', 'image', 'max:5120'], // ~5MB
            'anexo' => ['bail', 'sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'], // ~10MB
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cpf' => 'CPF',
            'nome' => 'nome',
            'email' => 'e-mail',
            'telefone' => 'telefone',
            'uf_id' => 'UF',
            'municipio_id' => 'município',
            'cargo' => 'cargo',
            'partido_id' => 'partido',
            'nascimento' => 'data de nascimento',
            'foto' => 'foto',
            'anexo' => 'anexo',
        ];
    }

    /**
     * Retorna mensagens de erro personalizadas para as regras de validação.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cpf.required' => 'O :attribute é obrigatório.',
            'cpf.regex' => 'O :attribute deve estar no formato 00000000000 ou 000.000.000-00.',
        ];
    }
}
