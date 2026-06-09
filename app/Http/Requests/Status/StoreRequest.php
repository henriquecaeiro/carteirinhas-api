<?php

namespace App\Http\Requests\Status;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação para criação de Status.
 *
 * Padrões:
 * - authorize(): ajuste conforme sua política/autenticação.
 * - rules()/attributes()/messages(): validação clara e mensagens amigáveis.
 */
class StoreRequest extends FormRequest
{
    /**
     * Autoriza a execução do request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validação.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['bail', 'required', 'string', 'max:191', 'unique:status,tipo'],
        ];
    }

    /**
     * Rótulos amigáveis.
     */
    public function attributes(): array
    {
        return [
            'tipo' => 'tipo do status',
        ];
    }

    /**
     * Mensagens personalizadas.
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'O :attribute é obrigatório.',
            'tipo.unique' => 'Já existe um status com este :attribute.',
        ];
    }
}
