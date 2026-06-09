<?php

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de listagem/pesquisa de carteirinhas.
 *
 * Define as regras de validação para os parâmetros de paginação e filtros
 * utilizados na listagem de carteirinhas, incluindo filtros por município, cargo,
 * status e data de alteração.
 */
class IndexRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Obs.: Autenticação/Autorização coarse-grained deve ficar em middleware/policies.
     * Aqui normalmente retornamos true e, se necessário, aplicamos regras finas com Gate/Policy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza os parâmetros antes da validação.
     *
     * Permite que o front envie "perPage" ou "perpage", unificando em "perpage".
     */
    protected function prepareForValidation(): void
    {
        $perPage = $this->input('perpage');

        if ($perPage === null) {
            $perPage = $this->input('perPage');
        }

        if ($perPage !== null) {
            $this->merge(['perpage' => $perPage]);
        }
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Convenções:
     * - "bail": ao falhar a primeira regra do campo, as demais não são avaliadas.
     * - "nullable": permite valor null; se null, regras subsequentes (ex.: integer) são ignoradas.
     * - Datas seguem o formato dia/mês/ano conforme especificado.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Paginação
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
            'perpage' => ['bail', 'nullable', 'integer', 'min:1', 'max:100'],

            // Filtros "externos" (API de contatos)
            'municipio_nome' => ['bail', 'nullable', 'string'],
            'cargo' => ['bail', 'nullable', 'integer'], // ajuste para 'string' se o front enviar texto

            // Filtros "locais"
            'status' => ['bail', 'nullable', 'integer', 'min:0'],
            'data_alteracao' => ['bail', 'nullable', 'date_format:d/m/Y'],

            // Contexto opcional
            'user_uuid' => ['bail', 'nullable', 'uuid'],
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
            // Regras genéricas
            'string' => 'O campo :attribute dever ser uma string.',
            'integer' => 'O campo :attribute deve ser numérico.',
            'date_format' => 'O campo :attribute deve ser uma data no formato dd/mm/aaaa',
            'uuid' => 'O campo :attribute deve ser um UUID válido.',
            'digits' => 'O campo :attribute deve conter exatamente :digits dígitos.',
            'max' => 'O campo :attribute não pode exceder :max.',
            // Você pode adicionar mensagens específicas por campo.ex: 'page.min' => '...'
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Aliases legíveis para os atributos (usados nas mensagens).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_usuario_logado' => 'ID do usuário logado',
            'page' => 'página',
            'municipio_nome' => 'município ou nome',
            'cpf' => 'CPF',
            'cargo' => 'cargo',
            'user_uuid' => 'uuid do usuário',
            'data_alteracao' => 'data de alteração',
            'perpage' => 'por página',
            'status' => 'status',
        ];
    }
}
