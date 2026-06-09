<?php

/**
 * CarteirinhaBulkRequest.php
 *
 * Valida paginação e filtro de status para o endpoint bulk.
 */

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de listagem em massa de carteirinhas.
 *
 * Define as regras de validação para os parâmetros de paginação e filtro de status
 * utilizados na consulta de carteirinhas em lote.
 */
class BulkRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     */
    public function authorize(): bool
    {
        return true; // usar middleware/policy para auth coarse-grained
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['bail', 'nullable', 'string', 'max:50'],
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
            'perpage' => ['bail', 'nullable', 'integer', 'min:1', 'max:100'],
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
            'status' => 'status',
            'page' => 'página',
            'perpage' => 'por página',
        ];
    }
}
