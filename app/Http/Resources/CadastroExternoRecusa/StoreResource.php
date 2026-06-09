<?php

namespace App\Http\Resources\CadastroExternoRecusa;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para retorno de recusa de cadastro externo.
 *
 * Wrapper: "item".
 * Campos: id_cadastro, status, notified.
 */
class StoreResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{id_cadastro:int,status:string,notified:bool}
     */
    public function toArray($request): array
    {
        return [
            'id_cadastro' => (int) ($this['id_cadastro'] ?? 0),
            'status' => (string) ($this['status'] ?? 'Recusado'),
            'notified' => (bool) ($this['notified'] ?? false),
        ];
    }
}
