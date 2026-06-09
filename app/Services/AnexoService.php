<?php

namespace App\Services;

use App\DTOs\Anexo\DeleteDTO;
use App\DTOs\Anexo\PublicDTO;
use App\DTOs\Anexo\ShowDTO;
use App\DTOs\Anexo\StoreDTO;
use App\DTOs\Anexo\UpdateDTO;
use App\Repositories\AnexosRepository;
use DomainException;

/**
 * Centraliza o ciclo de vida dos anexos de uma carteirinha.
 */
final class AnexoService
{
    public function __construct(
        private AnexosRepository $anexos,
    ) {}

    /**
     * Vincula um arquivo já armazenado à carteirinha.
     *
     * @return array{success:bool,message:string}
     */
    public function store(StoreDTO $dto): array
    {
        $this->anexos->createAnexo(
            carteirinhaId: $dto->carteirinhaId,
            path: $dto->path,
            nome: $dto->nome,
            tipo: $dto->tipo,
            descricao: $dto->descricao
        );

        return [
            'success' => true,
            'message' => 'O anexo foi salvo com sucesso.',
        ];
    }

    /**
     * Obtém a URL pública do anexo, validando existência e integridade.
     *
     * @return array{url:string} Payload padronizado com a URL pública
     *
     * @throws DomainException Quando o anexo não existe, está excluído ou o arquivo não está disponível.
     */
    public function getPublicUrl(ShowDTO $dto): array
    {
        $row = $this->anexos->findActiveById($dto->id);
        if (! $row) {
            throw new DomainException('Arquivo não encontrado.', 404);
        }

        $path = (string) ($row['caminho'] ?? '');
        if ($path === '' || ! $this->anexos->existsOnPublicDisk($path)) {
            throw new DomainException('Arquivo não encontrado.', 404);
        }

        $url = $this->anexos->publicUrlFromPath($path);

        return ['url' => $url];
    }

    /**
     * Atualiza o arquivo físico e retorna o registro atualizado.
     *
     * @return array{id:int,caminho:string,url:string}
     *
     * @throws \DomainException Quando o anexo não existe/está excluído.
     */
    public function updateFile(UpdateDTO $dto): array
    {
        $row = $this->anexos->findActiveById($dto->id);
        if (! $row) {
            throw new DomainException('Anexo não encontrado.', 404);
        }

        $updated = $this->anexos->replaceFile(
            id: $dto->id,
            file: $dto->file,
            userUuid: $dto->userUuid
        );

        $url = $this->anexos->publicUrlFromPath($updated['caminho'] ?? '');

        return [
            'id' => (int) $updated['id'],
            'caminho' => (string) $updated['caminho'],
            'url' => $url,
        ];
    }

    /**
     * Realiza a exclusão lógica (marca "excluido" = true) e retorna o estado final.
     *
     * @return array{id:int,excluido:bool}
     *
     * @throws DomainException Quando o anexo não é encontrado.
     */
    public function softDelete(DeleteDTO $dto): array
    {
        $row = $this->anexos->findById($dto->id);
        if (! $row) {
            throw new DomainException('Anexo não encontrado.', 404);
        }

        if ((bool) ($row['excluido'] ?? false) === true) {
            return [
                'id' => (int) $row['id'],
                'excluido' => true,
            ];
        }

        $this->anexos->softDeleteById($dto->id, $dto->userUuid);

        return [
            'id' => $dto->id,
            'excluido' => true,
        ];
    }

    /**
     * Resolve o caminho físico de um arquivo público sem expô-lo na resposta da API.
     *
     * @return string Caminho absoluto do arquivo pronto para resposta
     *
     * @throws \DomainException Arquivo não encontrado (404).
     */
    public function resolvePublicPath(PublicDTO $dto): string
    {
        $candidates = $this->anexos->candidatePaths($dto);

        $path = $this->anexos->firstExistingPath($candidates);
        if ($path === null) {
            throw new DomainException('Arquivo não encontrado', 404);
        }

        return $path;
    }
}
