<?php

namespace App\Http\Requests\CadastroExterno;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de aceite de um cadastro externo.
 *
 * Define as regras de validação para os dados necessários ao aceitar um cadastro externo,
 * incluindo informações pessoais, de contato, localização, cargo e justificativas.
 */
class AcceptRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autoriza a execução (refine via policies/middlewares se necessário).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Observações:
     * - Regras de negócio condicionais (ex.: exigir justificativa quando já há prefeito)
     *   ficam no Service (DomainException 422), pois dependem de I/O externo (API).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cpf' => ['bail', 'required', 'string'],
            'nome' => ['bail', 'required', 'string', 'max:255'],
            'genero' => ['bail', 'required', 'string', 'max:30'],
            'nascimento' => ['bail', 'required', 'date_format:d/m/Y'],
            'email' => ['bail', 'required', 'email', 'max:255'],
            'telefone' => ['bail', 'sometimes', 'nullable', 'string', 'max:30'],

            'municipio_id' => ['bail', 'required', 'integer', 'min:1'],
            'uf_id' => ['bail', 'required', 'integer', 'min:1'],
            'cargo' => ['bail', 'required', 'integer', 'min:1'],
            'partido_id' => ['bail', 'required', 'integer', 'min:1'],

            // Enviado apenas quando aplicável; regra “required_if” dinâmica fica no Service
            'justificativa' => ['bail', 'sometimes', 'nullable', 'integer', 'min:1'],

            // Aqui a etapa de “accept” recebe caminhos/URLs previamente salvos (não arquivos)
            'foto' => ['bail', 'sometimes', 'nullable', 'string', 'max:1024'],
            'anexo' => ['bail', 'sometimes', 'nullable', 'string', 'max:1024'],

            // auditoria/opcional
            'user_uuid' => ['bail', 'sometimes', 'nullable', 'uuid'],
            'id_usuario_logado' => ['bail', 'sometimes', 'nullable', 'uuid'],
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
            'nome' => 'nome',
            'genero' => 'gênero',
            'nascimento' => 'data de nascimento',
            'email' => 'e-mail',
            'telefone' => 'telefone',
            'municipio_id' => 'município',
            'uf_id' => 'UF',
            'cargo' => 'cargo',
            'partido_id' => 'partido',
            'justificativa' => 'justificativa',
            'foto' => 'foto',
            'anexo' => 'anexo',
            'user_uuid' => 'usuário logado',
            'id_usuario_logado' => 'usuário logado',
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
            'cpf.required' => 'O :attribute é obrigatório.',
            'nascimento.date_format' => 'A :attribute deve estar no formato dd/mm/aaaa.',
            'email.email' => 'Informe um :attribute válido.',
        ];
    }
}
