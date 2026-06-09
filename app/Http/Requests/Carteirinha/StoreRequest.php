<?php

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Form Request para validação da requisição de armazenamento de uma nova carteirinha.
 *
 * Define as regras de validação para os dados necessários ao criar ou atualizar
 * uma carteirinha, abrangendo informações pessoais, de contato, localização,
 * cargo, datas e a foto em base64.
 */
class StoreRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autorização fina (policies podem ser usadas aqui; coarse auth via middleware).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Regras de validação para criar/atualizar carteirinha.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Identificação pessoal
            'nome' => ['bail', 'required', 'string', 'max:255'],
            'cpf' => ['bail', 'required', 'string'],
            'sexo' => ['bail', 'required'],

            // Contato
            'telefone' => ['bail', 'nullable', 'string', 'max:30'],
            'email' => ['bail', 'nullable', 'email', 'max:255'],

            // Localidade e cargo
            'uf' => ['bail', 'required', 'integer', 'min:0'],
            'municipio' => ['bail', 'required', 'integer', 'min:0'],
            'cargo' => ['bail', 'required', 'integer', 'min:0'],
            'cargo_uuid' => ['bail', 'required', 'uuid'],
            'partido_id' => ['bail', 'required', 'integer', 'min:1'],

            // Datas (entrada como d/m/Y)
            'nascimento' => ['bail', 'required', 'date_format:d/m/Y'],
            'emissao' => ['bail', 'required', 'date_format:d/m/Y'],
            'validade' => ['bail', 'required', 'date_format:d/m/Y'],

            // Justificativa (opcional)
            'justificativa' => ['bail', 'required', 'integer', 'min:1'],

            // Foto (base64 data URL opcional)
            'foto' => ['bail', 'required', 'string', 'max:7000000'],

            // Contexto
            'user_uuid' => ['bail', 'required', 'uuid'],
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
            'integer' => 'O campo :attribute deve ser numérico.',
            'email' => 'Informe um e-mail válido.',
            'in' => 'O valor de :attribute é inválido.',
            'date_format' => 'O campo :attribute deve ser uma data no formato dd/mm/aaaa.',
            'uuid' => 'O campo :attribute deve ser um UUID válido.',
            'max' => 'O campo :attribute não pode exceder :max.',
            'min' => 'O campo :attribute deve ser no mínimo :min.',
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Alias legíveis para mensagens.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nome' => 'nome',
            'cpf' => 'CPF',
            'sexo' => 'sexo',
            'telefone' => 'telefone',
            'email' => 'e-mail',
            'uf' => 'estado',
            'municipio' => 'município',
            'cargo' => 'cargo',
            'cargo_uuid' => 'UUID do cargo',
            'partido_id' => 'partido',
            'nascimento' => 'data de nascimento',
            'emissao' => 'data de emissão',
            'validade' => 'data de validade',
            'justificativa' => 'justificativa',
            'foto' => 'foto',
            'user_uuid' => 'usuário',
        ];
    }
}
