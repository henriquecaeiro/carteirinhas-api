<?php

/**
 * ExternaRequest.php
 *
 * Valida a consulta externa por CPF (parametro de rota).
 */

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validacao da requisicao de consulta externa de carteirinha por CPF.
 *
 * Garante que o CPF fornecido seja valido e permite um UUID de usuario opcional
 * para fins de auditoria.
 */
class ExternaRequest extends FormRequest
{
    /**
     * Determina se o usuario esta autorizado a fazer esta requisicao.
     *
     * Autoriza a requisicao (auth coarse via middleware/policy).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza o CPF vindo como parametro de rota para o payload validado.
     */
    protected function prepareForValidation(): void
    {
        $routeCpf = $this->route('cpf');

        if ($routeCpf !== null && $this->input('cpf') === null) {
            $this->merge(['cpf' => $routeCpf]);
        }
    }

    /**
     * Retorna as regras de validacao que se aplicam a requisicao.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cpf' => ['bail', 'required', 'string', 'regex:/^(?:\d{11}|\d{3}\.\d{3}\.\d{3}\-\d{2})$/'],
            'user_uuid' => ['bail', 'nullable', 'uuid'],
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Alias para mensagens legiveis.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cpf' => 'CPF',
            'user_uuid' => 'usuario',
        ];
    }
}
