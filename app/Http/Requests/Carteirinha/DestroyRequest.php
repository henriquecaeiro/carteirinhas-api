<?php

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de exclusão (soft delete) de uma carteirinha.
 *
 * Define as regras de validação para o ID da carteirinha a ser excluída e um
 * UUID de usuário opcional para fins de auditoria.
 */
class DestroyRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autorização coarse-grained (policies/middlewares podem reforçar).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validação da requisição.
     *
     * - Aceita apenas ID numérico existente.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['bail', 'required', 'integer', 'exists:carteirinhas,id'],
            'user_uuid' => ['bail', 'nullable', 'uuid'], // opcional para auditoria
        ];
    }

    /**
     * Rótulos legíveis para mensagens de erro.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id' => 'ID da carteirinha',
            'user_uuid' => 'usuário',
        ];
    }
}
