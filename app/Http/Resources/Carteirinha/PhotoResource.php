<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a resposta de uma URL de foto.
 * Este recurso padroniza a saída para a URL da foto, garantindo
 * que a resposta tenha uma estrutura consistente com um wrapper "item".
 *
 * @property string|array{url: string} $resource A URL da foto ou um array contendo a URL.
 */
class PhotoResource extends JsonResource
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
     * @param  mixed  $request  A requisição HTTP.
     * @return array<string,string> A representação em array do recurso.
     */
    public function toArray($request): array
    {
        // Garante que a saída seja sempre um array com a chave 'url'.
        // Aceita tanto uma string direta quanto um array que já contenha a URL.
        return [
            'url' => (string) ($this['url'] ?? $this->resource),
        ];
    }
}
