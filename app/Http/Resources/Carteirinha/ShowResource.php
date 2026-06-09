<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a exibição detalhada de uma carteirinha.
 * Este recurso define a estrutura de dados para a visualização completa
 * de uma carteirinha, expondo todos os campos relevantes para o cliente.
 *
 * @property array{
 *   uuid: string,
 *   name: string,
 *   cpf: string,
 *   photo_url: string|null,
 *   nascimento: string,
 *   validade: string,
 *   cargo: string,
 *   partido: string|null,
 *   email: string,
 *   celular: string,
 *   sex: string,
 *   uf: string,
 *   municipio: string,
 *   emissao: string,
 *   status: mixed
 * } $resource
 */
class ShowResource extends JsonResource
{
    /**
     * Troca o wrapper padrão de "data" para "item".
     *
     * @var string
     */
    public static $wrap = 'item';

    /**
     * Transforma o recurso em um array.
     *
     * @param  Request  $request  A requisição HTTP.
     * @return array<string,mixed> A representação em array do recurso.
     */
    public function toArray($request): array
    {
        // O `$this->resource` é o array montado pelo `CarteirinhaService`.
        return [
            'uuid' => $this['uuid'] ?? null,
            'name' => $this['name'] ?? null,
            'cpf' => $this['cpf'] ?? null,
            'photo_url' => $this['photo_url'] ?? null,
            'nascimento' => $this['nascimento'] ?? null,
            'validade' => $this['validade'] ?? null,
            'cargo' => $this['cargo'] ?? null,
            'partido' => $this['partido'] ?? null,
            'email' => $this['email'] ?? null,
            'celular' => $this['celular'] ?? null,
            'sex' => $this['sex'] ?? null,
            'uf' => $this['uf'] ?? null,
            'municipio' => $this['municipio'] ?? null,
            'emissao' => $this['emissao'] ?? null,
            'status' => $this['status'] ?? null,
        ];
    }
}
