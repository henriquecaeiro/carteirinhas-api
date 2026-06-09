<?php

namespace App\Http\Requests\Anexo;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request de validação para servir arquivos do storage público.
 */
class PublicRequest extends FormRequest
{
    /**
     * Autoriza a execução do request (policies/middlewares podem refinar).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza dados antes da validação trazendo {folder} e {filename} da rota.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'folder' => $this->route('folder'),
            'filename' => $this->route('filename'),
        ]);
    }

    /**
     * Regras de validação para acesso a arquivo público.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'folder' => ['bail', 'required', 'string', 'regex:/^[A-Za-z0-9_-]+$/'],
            'filename' => ['bail', 'required', 'string', 'regex:/^[A-Za-z0-9_.-]+$/'],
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
            'folder' => 'pasta',
            'filename' => 'nome do arquivo',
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
            'folder.required' => 'A :attribute é obrigatória.',
            'folder.regex' => 'A :attribute contém caracteres inválidos.',
            'filename.required' => 'O :attribute é obrigatório.',
            'filename.regex' => 'O :attribute contém caracteres inválidos.',
        ];
    }
}
