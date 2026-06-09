<?php

namespace App\DTOs\Anexo;

use Illuminate\Http\UploadedFile;

/**
 * DTO para atualização do arquivo físico de um anexo.
 *
 * @property-read int                           $id        Identificador do anexo.
 * @property-read \Illuminate\Http\UploadedFile $file      Arquivo enviado (imagem ou PDF).
 * @property-read string|null                   $userUuid  Usuário responsável (auditoria).
 */
final class UpdateDTO
{
    public function __construct(
        public int $id,
        public UploadedFile $file,
        public ?string $userUuid = null,
    ) {}

    /**
     * Fábrica a partir dos dados já validados (Request).
     *
     * @param  int  $id  Identificador do anexo.
     * @param  \Illuminate\Http\UploadedFile  $file  Arquivo enviado.
     * @param  string|null  $userUuid  Usuário responsável (auditoria).
     */
    public static function fromValidated(int $id, UploadedFile $file, ?string $userUuid = null): self
    {
        return new self($id, $file, $userUuid);
    }
}
