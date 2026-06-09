<?php

/**
 * CarteirinhaGetByUuidRequest.php
 *
 * Valida a consulta por UUID (parametro de rota).
 */

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de consulta de carteirinha por UUID.
 *
 * Garante que o UUID fornecido seja válido e permite um UUID de usuário opcional
 * para fins de auditoria.
 */
class GetByUuidRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autoriza a requisição (auth coarse via middleware/policy).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza o UUID vindo como parâmetro de rota para o payload validado.
     */
    protected function prepareForValidation(): void
    {
        $routeUuid = $this->route('uuid');

        if ($routeUuid !== null && $this->input('uuid') === null) {
            $this->merge(['uuid' => $routeUuid]);
        }
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'uuid' => ['bail', 'required', 'uuid'],
            'user_uuid' => ['bail', 'nullable', 'uuid'], // se desejar auditar quem consultou
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Alias para mensagens legíveis.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'uuid' => 'UUID',
            'user_uuid' => 'usuário',
        ];
    }
}
