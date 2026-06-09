<?php

namespace App\Http\Resources\CadastroExterno;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da aceitação de um cadastro externo.
 * Este recurso define a estrutura de dados retornada após um cadastro
 * ser aceito, incluindo informações sobre o sucesso do salvamento de
 * arquivos e o envio de e-mails.
 *
 * @property array{
 *   uuid: string,
 *   cpf: string,
 *   carteirinha_id: int,
 *   status: string,
 *   foto_saved: bool,
 *   termo_saved: bool,
 *   email_sent: bool
 * } $resource
 */
class AcceptResource extends JsonResource
{
    /**
     * Define um wrapper singular para o recurso, removendo o wrapper "data" padrão.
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
            'uuid' => $this['uuid'] ?? null,
            'cpf' => $this['cpf'] ?? null,
            'carteirinha_id' => $this['carteirinha_id'] ?? null,
            'status' => $this['status'] ?? null,
            'foto_saved' => (bool) ($this['foto_saved'] ?? false),
            'termo_saved' => (bool) ($this['termo_saved'] ?? false),
            'email_sent' => (bool) ($this['email_sent'] ?? false),
        ];
    }
}
