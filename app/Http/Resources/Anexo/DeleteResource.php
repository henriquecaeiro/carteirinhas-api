<?php

namespace App\Http\Resources\Anexo;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para serializar a resposta de exclusão lógica.
 *
 * Boas práticas:
 * - Wrapper singular "item" (sem "data").
 * - Campos essenciais e explícitos (id e estado de exclusão).
 */
class DeleteResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{id:int,excluido:bool}
     */
    public function toArray($request): array
    {
        return [
            'id' => (int) ($this['id'] ?? 0),
            'excluido' => (bool) ($this['excluido'] ?? false),
        ];
    }
}
