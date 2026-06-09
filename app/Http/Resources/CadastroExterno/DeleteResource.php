<?php

namespace App\Http\Resources\CadastroExterno;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta da exclusão de um cadastro externo.
 * Este recurso estrutura a resposta para indicar o sucesso da operação
 * de exclusão, retornando o ID do registro e seu estado de exclusão.
 *
 * @property array{id: int, excluido: bool} $resource
 */
class DeleteResource extends JsonResource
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
     * @return array{id:int,excluido:bool} A representação em array do recurso.
     */
    public function toArray($request): array
    {
        return [
            'id' => (int) ($this['id'] ?? 0),
            'excluido' => (bool) ($this['excluido'] ?? false),
        ];
    }
}
