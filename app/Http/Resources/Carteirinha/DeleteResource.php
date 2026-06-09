<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da exclusão de uma carteirinha.
 * Este recurso estrutura a resposta para fornecer um feedback claro
 * sobre a operação de exclusão, indicando se o registro existia,
 * se já estava excluído e o número de registros afetados.
 *
 * @property array{
 *   id: int,
 *   cpf: string|null,
 *   existed: bool,
 *   alreadyExcluded: bool,
 *   affected: int
 * } $resource
 */
class DeleteResource extends JsonResource
{
    /**
     * Define o wrapper "item" para o recurso, em vez do padrão "data".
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
            'id' => (int) ($this['id'] ?? 0),
            'cpf' => $this['cpf'] ?? null,
            'existed' => (bool) ($this['existed'] ?? false),
            'alreadyExcluded' => (bool) ($this['alreadyExcluded'] ?? false),
            'affected' => (int) ($this['affected'] ?? 0),
        ];
    }
}
