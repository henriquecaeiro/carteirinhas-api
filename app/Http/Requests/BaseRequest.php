<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Classe base para Form Requests da aplicação.
 *
 * Abstrai a lógica comum de autorização, regras de validação, mensagens de erro
 * e nomes de atributos, permitindo que as classes filhas herdem e estendam
 * esse comportamento padrão.
 */
abstract class BaseRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Por padrão, permite todas as requisições. As classes filhas podem
     * sobrescrever este método para implementar lógica de autorização específica.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna um array de regras de validação comuns.
     *
     * Define regras de validação que são frequentemente reutilizadas em diferentes
     * requests, como a validação de nome, CPF, cargo e localidade.
     *
     * @return array<string, mixed>
     */
    public function baseRules(): array
    {
        return [
            'nome' => ['bail', 'required', 'string', 'max:255'],
            'cpf' => [
                'bail',
                'required',
                'string',
                'digits:11',
                Rule::unique('cadastro_externo', 'cpf'),
            ],
            'cargo' => ['bail', 'required', 'integer'],
            'uf_id' => ['bail', 'required', 'integer'],
            'municipio_id' => ['bail', 'required', 'integer'],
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
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser numérico.',
            'string' => 'O campo :attribute deve ser um texto.',
            'digits' => 'O campo :attribute deve conter exatamente :digits dígitos.',
            'max.string' => 'O campo :attribute pode ter no máximo :max caracteres.',
            'email' => 'Informe um e-mail válido.',
            'unique' => 'O(a) :attribute já existe',
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Mapeia os nomes dos campos do request para nomes mais amigáveis que serão
     * exibidos nas mensagens de validação (ex: 'uf_id' => 'UF').
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nome' => 'nome',
            'cpf' => 'CPF',
            'cargo' => 'cargo',
            'uf_id' => 'UF',
            'municipio_id' => 'município',
            'email' => 'e-mail',
            'email_cargo' => 'e-mail do cargo',
            'telefone' => 'telefone',
            'telefone_cargo' => 'telefone do cargo',
            'foto' => 'foto',
            'anexo' => 'anexo',
            'observacao' => 'observação',
        ];
    }
}
