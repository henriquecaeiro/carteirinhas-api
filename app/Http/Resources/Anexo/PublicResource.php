<?php

namespace App\Http\Resources\Anexo;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para serializar metadados de um arquivo público.
 *
 * Wrapper: "item".
 * Campos esperados no $resource:
 * - folder   : string (pasta lógica pedida)
 * - filename : string (nome do arquivo)
 * - url      : string (URL pública correspondente)
 * - mime     : string|null (MIME type, opcional)
 * - size     : int|null (tamanho em bytes, opcional)
 */
class PublicResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{
     *   folder:string,
     *   filename:string,
     *   url:string,
     *   mime:?string,
     *   size:?int
     * }
     */
    public function toArray($request): array
    {
        return [
            'folder' => (string) ($this['folder'] ?? ''),
            'filename' => (string) ($this['filename'] ?? ''),
            'url' => (string) ($this['url'] ?? ''),
            'mime' => $this['mime'] ?? null,
            'size' => isset($this['size']) ? (int) $this['size'] : null,
        ];
    }
}
