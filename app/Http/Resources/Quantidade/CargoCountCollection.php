<?php

namespace App\Http\Resources\Quantidade;

use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * ResourceCollection para contagens por cargo.
 *
 * Wrapper: "items".
 */
class CargoCountCollection extends ResourceCollection
{
    public $collects = CargoCountResource::class;

    public static $wrap = 'items';
}
