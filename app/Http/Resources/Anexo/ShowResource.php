<?php

namespace App\Http\Resources\Anexo;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource responsável por serializar a URL do anexo.
 *
 * Boas práticas:
 * - Usar wrapper singular "item" (evitar "data").
 * - Manter shape simples e explícito.
 */
class ShowResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{url:string}
     */
    public function toArray($request): array
    {
        return [
            'url' => (string) ($this['url'] ?? ''),
        ];
    }
}
