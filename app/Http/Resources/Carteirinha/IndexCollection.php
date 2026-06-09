<?php

namespace App\Http\Resources\Carteirinha;

use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Coleção de recursos para a listagem de carteirinhas.
 *
 * Envelopa uma lista de `CarteirinhaResource` e monta a resposta final
 * sem o wrapper "data", permitindo a adição de metadados como `success` e `message`
 * através do método `additional()`.
 */
class IndexCollection extends ResourceCollection
{
    /**
     * O wrapper da coleção (chave raiz). `null` remove o wrapper 'data'.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Converte a coleção em um array.
     * Gera um array de 'items', mapeando cada item com o `CarteirinhaResource`.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string,mixed>
     */
    public function toArray($request): array
    {
        // O método resolve() retorna a lista de recursos sem o wrapper.
        $items = IndexResource::collection($this->collection)->resolve($request);

        return [
            'items' => $items,
        ];
    }

    /**
     * Evita a adição de chaves duplicadas através do método `with()`.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string,mixed>
     */
    public function with($request): array
    {
        return [];
    }

    /**
     * Monta a resposta final em JSON sem o wrapper "data".
     * Mescla as chaves passadas em `additional()` (ex: success, message, meta).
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
