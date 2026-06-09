<?php

namespace App\Http\Resources\Status;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para um único Status.
 *
 * Wrapper: "item".
 */
class StatusResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{id:int,tipo:string,created_at:?string,updated_at:?string}
     */
    public function toArray($request): array
    {
        return [
            'id' => (int) $this->id,
            'tipo' => (string) $this->tipo,
            'created_at' => optional($this->created_at)->toDateTimeString(),
            'updated_at' => optional($this->updated_at)->toDateTimeString(),
        ];
    }
}
