<?php

namespace App\Http\Requests\CadastroExterno;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de listagem de cadastros externos.
 *
 * Define as regras de validação para os parâmetros de paginação e filtros
 * utilizados na listagem de cadastros externos.
 */
class IndexRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autorização coarse-grained (refinada por middleware/policies se necessário).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Regras de validação para paginação e filtros.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
            'perpage' => ['bail', 'nullable', 'integer', 'min:1', 'max:100'],
            'status' => ['bail', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Rótulos legíveis (usados em mensagens de erro).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'page' => 'página',
            'perpage' => 'itens por página',
            'status' => 'status',
        ];
    }
}
