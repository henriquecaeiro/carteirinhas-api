<?php

namespace App\Http\Requests\CadastroExterno;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request para validação da requisição de armazenamento de um novo cadastro externo.
 *
 * Define as regras de validação para os dados de um novo cadastro, incluindo
 * informações pessoais, de contato, localização, cargo e arquivos (foto e anexo).
 */
class StoreRequest extends FormRequest
{
    /**
     * Determina se o usuário está autorizado a fazer esta requisição.
     *
     * Autorização coarse-grained. Policies/middlewares podem refinar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retorna as regras de validação que se aplicam à requisição.
     *
     * Regras de validação:
     * - foto é obrigatória (image);
     * - anexo é opcional (pdf/imagem);
     * - nascimento no formato d/m/Y.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nome' => ['bail', 'required', 'string', 'max:255'],
            'cpf' => ['bail', 'required', 'string', 'digits:11', Rule::unique('cadastro_externo', 'cpf')],
            'email' => ['bail', 'required', 'email', 'max:255'],
            'telefone' => ['bail', 'required', 'string', 'regex:/^\\d{11}$/'],
            'genero' => ['bail', 'required', 'string', 'max:30'],
            'observacao' => ['bail', 'nullable', 'string', 'max:255'],

            'uf_id' => ['bail', 'required', 'integer', 'min:1'],
            'municipio_id' => ['bail', 'required', 'integer', 'min:1'],

            'cargo' => ['bail', 'required', 'integer', 'min:1'],
            'partido_id' => ['bail', 'required', 'integer', 'min:1'],
            'nascimento' => ['bail', 'required', 'date_format:d/m/Y'],

            'foto' => ['bail', 'required', 'file', 'image', 'max:5120'], // até ~5MB
            'anexo' => ['bail', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'], // até ~10MB
        ];
    }

    /**
     * Retorna nomes de atributos personalizados para as mensagens de erro.
     *
     * Rótulos legíveis.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nome' => 'nome',
            'cpf' => 'CPF',
            'email' => 'e-mail',
            'telefone' => 'telefone',
            'genero' => 'gênero',
            'uf_id' => 'UF',
            'municipio_id' => 'município',
            'cargo' => 'cargo',
            'partido_id' => 'partido',
            'nascimento' => 'data de nascimento',
            'observacao' => 'observação',
            'foto' => 'foto',
            'anexo' => 'anexo',
        ];
    }
}
