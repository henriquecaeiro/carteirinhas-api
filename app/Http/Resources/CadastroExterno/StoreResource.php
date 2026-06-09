<?php

namespace App\Http\Resources\CadastroExterno;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da criação de um novo cadastro externo.
 * Este recurso estrutura a resposta para incluir o ID do novo cadastro,
 * informações sobre os arquivos salvos e o status do envio de e-mail.
 *
 * @property array{
 *   id: int,
 *   foto: string|null,
 *   anexo: string|null,
 *   email_sent: bool,
 *   estado: string|null,
 *   municipio: string|null,
 *   cargo_label: string|null
 * } $resource
 */
class StoreResource extends JsonResource
{
    /**
     * Define um wrapper singular para o recurso.
     *
     * @var string
     */
    public static $wrap = 'item';

    /**
     * Transforma o recurso em um array.
     *
     * @param  mixed  $request  A requisição HTTP.
     * @return array<string,mixed> A representação em array do recurso.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this['id'] ?? null,
            'foto' => $this['foto'] ?? null,
            'anexo' => $this['anexo'] ?? null,
            'email_sent' => (bool) ($this['email_sent'] ?? false),

            // Campos informativos para complementar a resposta.
            'estado' => $this['estado'] ?? null,
            'municipio' => $this['municipio'] ?? null,
            'cargo_label' => $this['cargo_label'] ?? null,
        ];
    }
}
