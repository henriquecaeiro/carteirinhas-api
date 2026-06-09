<?php

namespace App\Http\Resources\Quantidade;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para total simples (pendências).
 *
 * Wrapper: "item".
 */
class PendingCountResource extends JsonResource
{
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{total:int}
     */
    public function toArray($request): array
    {
        return [
            'total' => (int) data_get($this->resource, 'total', 0),
        ];
    }
}
