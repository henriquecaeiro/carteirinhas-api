<?php

/**
 * CarteirinhaPrintRequest.php
 *
 * Valida a entrada para marcar a carteirinha como "Impresso".
 */

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de marcação de carteirinha como "impressa".
 *
 * Garante que o CPF e o UUID do usuário sejam fornecidos para registrar a ação
 * de impressão de uma carteirinha.
 */
class PrintRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     */
    public function authorize(): bool
    {
        return true; // autenticação/autorização coarse via middleware/policy
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cpf' => ['bail', 'required', 'string', 'digits:11'],
            'user_uuid' => ['bail', 'required', 'uuid'],
            'id_usuario_logado' => ['bail', 'nullable', 'uuid'],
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
            'string' => 'O campo :attribute deve ser uma string.',
            'uuid' => 'O campo :attribute deve ser um UUID válido.',
            'digits' => 'O campo :attribute deve conter exatamente :digits dígitos.',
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
            'user_uuid' => 'usuário',
            'id_usuario_logado' => 'usuário',
        ];
    }
}
