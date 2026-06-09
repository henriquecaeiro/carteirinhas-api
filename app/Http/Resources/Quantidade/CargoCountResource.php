<?php

namespace App\Http\Resources\Quantidade;

use App\Helpers\CargosHelper;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para um item de contagem por cargo.
 *
 * Wrapper: "item".
 */
class CargoCountResource extends JsonResource
{
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{valor:string,total:int}
     */
    public function toArray($request): array
    {
        $cargoId = (int) data_get($this->resource, 'cargo_id', 0);
        $total = (int) data_get($this->resource, 'total', 0);

        return [
            'valor' => CargosHelper::labelFromId($cargoId),
            'total' => $total,
        ];
    }
}
