<?php

/**
 * BulkItemResource.php
 *
 * Mapeia o item reduzido retornado pelo bulk.
 */

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar um item individual em uma operação em massa.
 * Este recurso define a estrutura de dados para cada item retornado
 * em uma resposta de listagem em massa, expondo apenas os campos essenciais.
 *
 * @property array{
 *   uuid: string,
 *   cpf: string,
 *   nome: string,
 *   cargo: string|null,
 *   estado: string,
 *   municipio: string
 * } $resource
 */
class BulkItemResource extends JsonResource
{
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
            'cpf' => $this['cpf'] ?? null,
            'nome' => $this['nome'] ?? null,
            'cargo' => $this['cargo'] ?? null,
            'estado' => $this['estado'] ?? null,
            'municipio' => $this['municipio'] ?? null,
        ];
    }
}
