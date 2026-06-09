<?php

namespace App\Http\Resources\Quantidade;

use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * ResourceCollection para contagens por status.
 *
 * Wrapper: "items".
 */
class StatusCountCollection extends ResourceCollection
{
    public $collects = StatusCountResource::class;

    public static $wrap = 'items';
}
