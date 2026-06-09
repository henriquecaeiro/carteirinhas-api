<?php

namespace App\Http\Requests\Carteirinha;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida a atualização da pessoa e da carteirinha nas duas fontes de dados.
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'user_uuid' => ['bail', 'required', 'uuid'],
            'nome' => ['bail', 'required', 'string', 'max:255'],
            'cpf' => ['bail', 'required', 'string'],
            'nascimento' => ['bail', 'required', 'date_format:d/m/Y'],
            'sexo' => ['bail', 'required'],
            'uf' => ['bail', 'required', 'integer', 'min:1'],
            'municipio' => ['bail', 'required', 'integer', 'min:1'],
            'cargo' => ['bail', 'required', 'integer', 'min:1'],
            'cargo_uuid' => ['bail', 'nullable', 'uuid'],
            'partido_id' => ['bail', 'required', 'integer', 'min:1'],
            'telefone' => ['bail', 'required', 'string', 'max:30'],
            'email' => ['bail', 'required', 'email', 'max:255'],
            'foto' => ['bail', 'nullable', 'string', 'max:7000000'],
            'termo' => ['bail', 'nullable', 'string', 'max:14000000'],
            'validade' => ['bail', 'required', 'date_format:d/m/Y'],
            'justificativa' => ['bail', 'nullable', 'integer', 'min:1'],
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
            'uuid' => 'UUID da pessoa',
            'user_uuid' => 'usuário',
            'nome' => 'nome',
            'cpf' => 'CPF',
            'nascimento' => 'data de nascimento',
            'sexo' => 'sexo',
            'uf' => 'estado (UF)',
            'municipio' => 'município',
            'cargo' => 'cargo',
            'cargo_uuid' => 'UUID do cargo',
            'partido_id' => 'partido',
            'telefone' => 'telefone',
            'email' => 'e-mail',
            'foto' => 'foto',
            'termo' => 'termo',
            'validade' => 'validade',
            'justificativa' => 'justificativa',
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
            'date_format' => 'O campo :attribute deve ser uma data no formato dd/mm/aaaa.',
            'uuid' => 'O campo :attribute deve ser um UUID válido.',
            'max' => 'O campo :attribute não pode exceder :max.',
            'min' => 'O campo :attribute deve ser no mínimo :min.',
        ];
    }
}
