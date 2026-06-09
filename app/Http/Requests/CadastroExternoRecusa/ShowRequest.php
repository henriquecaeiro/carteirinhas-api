<?php

namespace App\Http\Requests\CadastroExternoRecusa;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validacao para exibicao dos detalhes de recusa por id de cadastro.
 *
 * Boas praticas:
 * - authorize(): ajustar conforme regras de autorizacao da aplicacao.
 * - prepareForValidation(): traz {id} da rota para o payload validado.
 * - rules()/attributes()/messages(): clareza e mensagens amigaveis.
 */
class ShowRequest extends FormRequest
{
    /**
     * Autoriza a execucao do request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza/mescla dados antes da validacao.
     * Traz o parametro de rota {id} para o input validado.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id' => $this->route('id'),
        ]);
    }

    /**
     * Regras de validacao.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['bail', 'required', 'integer', 'min:1'],
        ];
    }

    /**
     * Rotulos amigaveis.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id' => 'ID do cadastro',
        ];
    }

    /**
     * Mensagens personalizadas.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'O :attribute e obrigatorio.',
            'id.integer' => 'O :attribute deve ser numerico.',
            'id.min' => 'O :attribute deve ser maior ou igual a 1.',
        ];
    }
}
