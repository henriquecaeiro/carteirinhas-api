<?php

namespace App\Http\Resources\Anexo;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para serializar a resposta da atualização de anexo.
 *
 * Boas práticas:
 * - Wrapper singular "item" (sem "data").
 * - Campos essenciais e explícitos (id, caminho e url pública).
 */
class UpdateResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{id:int,caminho:string,url:string}
     */
    public function toArray($request): array
    {
        return [
            'id' => (int) ($this['id'] ?? 0),
            'caminho' => (string) ($this['caminho'] ?? ''),
            'url' => (string) ($this['url'] ?? ''),
        ];
    }
}
