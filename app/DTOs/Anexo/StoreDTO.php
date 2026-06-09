<?php

namespace App\DTOs\Anexo;

use App\Http\Requests\Anexo\StoreRequest;

/**
 * DTO para armazenamento de um novo anexo.
 *
 * @property-read int         $carteirinhaId Identificador da carteirinha.
 * @property-read string|null $descricao     Descrição do anexo.
 * @property-read string      $nome          Nome amigável do anexo.
 * @property-read string      $tipo          Tipo do anexo.
 * @property-read string      $path          Caminho armazenado no disco público.
 */
final class StoreDTO
{
    public function __construct(
        public int $carteirinhaId,
        public ?string $descricao,
        public string $nome,
        public string $tipo,
        public string $path,
    ) {}

    /**
     * Fábrica a partir de um FormRequest já validado.
     * Centraliza a criação do arquivo e devolve os dados prontos para persistência.
     *
     * @param  StoreRequest  $request  Request validado com os dados do anexo.
     */
    public static function fromRequest(StoreRequest $request): self
    {
        $validated = $request->validated();

        $file = $request->file('arquivo');

        if (! $file) {
            throw new \InvalidArgumentException('Arquivo não informado.');
        }

        $path = $file->store('files', 'public');

        return new self(
            carteirinhaId: (int) $validated['id'],
            descricao: $validated['descricao'] ?? null,
            nome: (string) $validated['nome'],
            tipo: (string) $validated['tipo'],
            path: $path,
        );
    }
}
