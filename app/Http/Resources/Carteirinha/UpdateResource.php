<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da atualização de uma carteirinha.
 * Este recurso estrutura a resposta para fornecer um feedback detalhado
 * sobre as várias etapas do processo de atualização, como a atualização
 * de status, salvamento de arquivos e atualização de dados externos.
 *
 * @property array{
 *   uuid: string,
 *   carteirinha_id: int,
 *   external_updated: bool,
 *   status_updated: bool,
 *   carteira_ativada: bool,
 *   foto_saved: bool,
 *   termo_saved: bool,
 *   validade_updated: bool
 * } $resource
 */
class UpdateResource extends JsonResource
{
    /**
     * Define o wrapper "item" para o recurso.
     *
     * @var string
     */
    public static $wrap = 'item';

    /**
     * Transforma o recurso em um array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'uuid' => $this['uuid'] ?? null,
            'carteirinha_id' => $this['carteirinha_id'] ?? null,
            'external_updated' => (bool) ($this['external_updated'] ?? false),
            'status_updated' => (bool) ($this['status_updated'] ?? false),
            'carteira_ativada' => (bool) ($this['carteira_ativada'] ?? false),
            'foto_saved' => (bool) ($this['foto_saved'] ?? false),
            'termo_saved' => (bool) ($this['termo_saved'] ?? false),
            'validade_updated' => (bool) ($this['validade_updated'] ?? false),
        ];
    }
}
