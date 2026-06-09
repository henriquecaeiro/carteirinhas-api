<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Coleção de recursos para operações em massa de carteirinhas.
 * Esta classe envelopa uma coleção de itens de carteirinha, utilizando
 * `BulkItemResource` para formatar cada item individualmente.
 * O wrapper de dados padrão é removido para uma resposta JSON mais limpa.
 */
class BulkCollection extends ResourceCollection
{
    /**
     * Remove o wrapper "data" da resposta da coleção.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Transforma a coleção de recursos em um array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        // Aplica o BulkItemResource a cada item da coleção e os envolve em uma chave "items".
        $items = BulkItemResource::collection($this->collection)->resolve($request);

        return ['items' => $items];
    }

    /**
     * Define dados adicionais que devem ser retornados com o array de recursos.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function with($request): array
    {
        return [];
    }

    /**
     * Customiza a resposta de saída da coleção.
     * Mescla o payload principal com quaisquer dados adicionais definidos.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toResponse($request)
    {
        $payload = $this->toArray($request);
        if (! empty($this->additional)) {
            $payload = array_merge($payload, $this->additional);
        }

        return response()->json($payload);
    }
}
