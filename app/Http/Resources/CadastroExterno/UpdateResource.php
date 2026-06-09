<?php

namespace App\Http\Resources\CadastroExterno;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da atualização de um cadastro externo.
 * Este recurso estrutura a resposta para confirmar a atualização, retornando
 * o ID do cadastro e indicando se a foto e o anexo foram atualizados.
 *
 * @property array{
 *   id: int,
 *   foto: string|null,
 *   anexo: string|null,
 *   foto_updated: bool,
 *   anexo_updated: bool
 * } $resource
 */
class UpdateResource extends JsonResource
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
            'id' => $this['id'] ?? null,
            'foto' => $this['foto'] ?? null,
            'anexo' => $this['anexo'] ?? null,
            'foto_updated' => (bool) ($this['foto_updated'] ?? false),
            'anexo_updated' => (bool) ($this['anexo_updated'] ?? false),
        ];
    }
}
