<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da criação de uma nova carteirinha.
 * Este recurso estrutura a resposta para fornecer um feedback sobre as
 * várias etapas do processo de criação, como a criação da pessoa,
 * atualização externa e salvamento de arquivos.
 *
 * @property array{
 *   pessoa_uuid: string,
 *   carteirinha_id: int,
 *   created_person: bool,
 *   external_updated: bool,
 *   carteira_ativada: bool,
 *   status_created: bool,
 *   foto_saved: bool
 * } $resource
 */
class StoreResource extends JsonResource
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
            'pessoa_uuid' => $this['pessoa_uuid'] ?? null,
            'carteirinha_id' => $this['carteirinha_id'] ?? null,
            'created_person' => (bool) ($this['created_person'] ?? false),
            'external_updated' => (bool) ($this['external_updated'] ?? false),
            'carteira_ativada' => (bool) ($this['carteira_ativada'] ?? false),
            'status_created' => (bool) ($this['status_created'] ?? false),
            'foto_saved' => (bool) ($this['foto_saved'] ?? false),
        ];
    }
}
