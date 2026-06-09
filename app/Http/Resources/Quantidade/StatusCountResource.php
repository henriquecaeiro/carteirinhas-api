<?php

namespace App\Http\Resources\Quantidade;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para um item de contagem por status (último status).
 *
 * Wrapper: "item".
 */
class StatusCountResource extends JsonResource
{
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{valor:string,total:int}
     */
    public function toArray($request): array
    {
        return [
            'valor' => (string) data_get($this->resource, 'valor', ''),
            'total' => (int) data_get($this->resource, 'total', 0),
        ];
    }
}
