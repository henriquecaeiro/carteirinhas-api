<?php

namespace App\Http\Requests\Anexo;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request de validação para atualização do arquivo de um anexo.
 */
class UpdateRequest extends FormRequest
{
    /**
     * Autoriza a execução do request (policies/middlewares podem refinar).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza dados antes da validação trazendo o parâmetro de rota {id}.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id' => $this->route('id'),
        ]);
    }

    /**
     * Regras de validação para atualizar o arquivo do anexo.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['bail', 'required', 'integer', 'min:1'],
            'arquivo' => ['bail', 'required', 'file', 'image'],
            'user_uuid' => ['bail', 'sometimes', 'nullable', 'uuid'],
        ];
    }

    /**
     * Nomes amigáveis dos atributos.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id' => 'identificador do anexo',
            'arquivo' => 'arquivo',
        ];
    }

    /**
     * Mensagens personalizadas para regras de validação.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'O :attribute é obrigatório.',
            'id.integer' => 'O :attribute deve ser numérico.',
            'id.min' => 'O :attribute deve ser maior que zero.',
            'arquivo.required' => 'O :attribute é obrigatório.',
            'arquivo.image' => 'O :attribute deve ser uma imagem válida.',
        ];
    }
}
