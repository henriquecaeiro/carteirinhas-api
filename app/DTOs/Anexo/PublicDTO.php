<?php

namespace App\DTOs\Anexo;

/**
 * DTO para resolver o caminho público de um arquivo de anexo.
 *
 * @property-read string $folder   Pasta base (sem barras).
 * @property-read string $filename Nome do arquivo (sanitizado via basename).
 */
final class PublicDTO
{
    public function __construct(
        public string $folder,
        public string $filename
    ) {}

    /**
     * Fábrica a partir de parâmetros de rota validados.
     * Aplica `basename` no filename para evitar path traversal.
     *
     * @param  string  $folder  Pasta base informada na rota.
     * @param  string  $filename  Nome do arquivo recebido na rota.
     */
    public static function fromRoute(string $folder, string $filename): self
    {
        return new self(
            folder: $folder,
            filename: basename($filename)
        );
    }
}
