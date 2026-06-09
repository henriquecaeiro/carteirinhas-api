<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da consulta externa.
 *
 * @property array{foto: ?string, emissao: ?string} $resource
 */
class ExternaResource extends JsonResource
{
    /**
     * Troca o wrapper padrao de "data" para "item".
     *
     * @var string
     */
    public static $wrap = 'item';

    /**
     * Transforma o recurso em um array.
     *
     * @param  mixed  $request  A requisicao HTTP.
     * @return array<string,?string> A representacao em array do recurso.
     */
    public function toArray($request): array
    {
        return [
            'foto' => $this['foto'] ?? null,
            'emissao' => $this['emissao'] ?? null,
        ];
    }
}
