<?php

namespace App\Http\Resources\Status;

use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * ResourceCollection para múltiplos Status.
 *
 * Wrapper: "items".
 * Cada item é serializado via StatusResource.
 */
class StatusCollection extends ResourceCollection
{
    /** Força a coleção a serializar itens via StatusResource */
    public $collects = StatusResource::class;

    /** Wrapper plural no padrão do projeto. */
    public static $wrap = 'items';

    /**
     * @param  mixed  $request
     * @return array<int, mixed>
     */
    public function toArray($request): array
    {
        // Usa a serialização do StatusResource em cada item.
        return parent::toArray($request);
    }
}
