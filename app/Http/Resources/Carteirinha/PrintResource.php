<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da operação de impressão de carteirinha.
 * Este recurso estrutura a resposta para indicar o resultado da atualização
 * de status da carteirinha durante o processo de impressão.
 *
 * @property array{
 *   updated: bool,
 *   carteirinha_id: int,
 *   previous_status_id: int|null,
 *   current_status_id: int|null
 * } $resource
 */
class PrintResource extends JsonResource
{
    /**
     * Define o wrapper "item" para o recurso.
     *
     * @var string
     */
    public static $wrap = 'item';

    /**
     * Transforma o recurso em um array.
     * O array de entrada é montado no `CarteirinhaService`.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        // Mapeia os dados recebidos do serviço para a resposta da API.
        return [
            'updated' => (bool) ($this['updated'] ?? false),
            'carteirinha_id' => (int) ($this['carteirinha_id'] ?? 0),
            'previous_status_id' => $this['previous_status_id'] ?? null,
            'current_status_id' => $this['current_status_id'] ?? null,
        ];
    }
}
