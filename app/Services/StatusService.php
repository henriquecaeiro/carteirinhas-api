<?php

namespace App\Services;

use App\DTOs\Status\ShowDTO;
use App\DTOs\Status\StoreDTO;
use App\DTOs\Status\UpdateDTO;
use App\Models\Status;
use App\Repositories\StatusRepository;
use Illuminate\Support\Collection;

/**
 * Regras de negócio para Status.
 *
 * Mantém o Controller fino e concentra a lógica de orquestração aqui.
 */
final class StatusService
{
    public function __construct(
        private StatusRepository $repo
    ) {}

    /**
     * Lista todos os status.
     *
     * @return Collection<int, Status>
     */
    public function index(): Collection
    {
        return $this->repo->all();
    }

    /**
     * Cria um novo status.
     */
    public function store(StoreDTO $dto): Status
    {
        return $this->repo->create($dto->tipo);
    }

    /**
     * Exibe um status por ID.
     */
    public function show(ShowDTO $dto): ?Status
    {
        return $this->repo->findById($dto->id);
    }

    /**
     * Atualiza o tipo de um status.
     */
    public function update(UpdateDTO $dto): ?Status
    {
        return $this->repo->updateTipoById($dto->id, $dto->tipo);
    }
}
