<?php

namespace App\Http\Requests\CadastroExternoRecusa;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validacao para registrar/atualizar recusa de cadastro externo.
 */
class StoreRequest extends FormRequest
{
    /**
     * Autoriza a execucao do request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validacao para salvar/atualizar recusa.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_cadastro' => ['bail', 'required', 'integer', 'min:1'],
            'nome_email' => ['bail', 'required', 'string', 'max:255'],
            'recusa_email' => ['bail', 'required', 'email', 'max:255'],
            'id_usuario_logado' => ['bail', 'required', 'uuid'],

            'observacao' => ['bail', 'sometimes', 'nullable', 'string', 'max:2000'],

            'motivos' => ['bail', 'sometimes', 'array'],
            'motivos.*' => ['bail', 'string', 'max:100'],
        ];
    }

    /**
     * Rotulos amigaveis para os campos.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_cadastro' => 'ID do cadastro',
            'nome_email' => 'nome do destinatario',
            'recusa_email' => 'e-mail do destinatario',
            'id_usuario_logado' => 'usuario logado',
            'observacao' => 'observacao',
            'motivos' => 'motivos da recusa',
        ];
    }

    /**
     * Mensagens personalizadas de erro de validacao.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_cadastro.required' => 'O :attribute e obrigatorio.',
            'id_cadastro.integer' => 'O :attribute deve ser numerico.',
            'recusa_email.email' => 'Informe um e-mail valido.',
            'id_usuario_logado.required' => 'Informe o usuario logado.',
        ];
    }
}
