<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar um item individual na listagem de carteirinhas.
 *
 * @property array{
 *   id?: int,
 *   nome?: string,
 *   nome_razao?: string,
 *   cpf?: string,
 *   cpf_cnpj?: string,
 *   municipio_nome?: string,
 *   cargo?: string,
 *   status?: mixed
 * } $resource
 */
class IndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'] ?? null,
            'nome' => $this['nome'] ?? $this['nome_razao'] ?? null,
            'cpf' => $this['cpf'] ?? $this['cpf_cnpj'] ?? null,
            'municipio_nome' => $this['municipio']['descricao'] ?? null,
            'uf' => $this['municipio']['sigla_uf'] ?? null,
            'cargo' => $this['cargo'] ?? null,
            'status' => $this['status'] ?? null,
        ];
    }
}
