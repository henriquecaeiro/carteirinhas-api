<?php

namespace App\Services\Strategies;

use App\DTOs\Carteirinha\FilterDTO;
use App\DTOs\Carteirinha\PaginationDTO;
use App\Repositories\ApiRepository;
use App\Repositories\CarteirinhasRepository;
use App\Repositories\StatusRepository;
use App\Repositories\StatusUsuarioRepository;
use App\Support\Cpf;
use Carbon\Carbon;

/**
 * Implementa a estrategia de busca de carteirinhas utilizando apenas filtros externos (API).
 * Esta estrategia e acionada quando a consulta do usuario envolve apenas criterios
 * que podem ser resolvidos pela API externa, como dados de contato.
 */
final class ApiStrategy implements CarteirinhaFetcherStrategy
{
    /**
     * @param  ApiRepository  $external  Repositorio para chamadas a API externa.
     * @param  CarteirinhasRepository  $carteirinhas  Repositorio para acesso aos dados locais.
     * @param  StatusRepository  $statusRepo  Repositorio para acesso aos status.
     * @param  StatusUsuarioRepository  $statusUsuarioRepo  Repositorio para manipular status de usuarios.
     */
    public function __construct(
        private ApiRepository $external,
        private CarteirinhasRepository $carteirinhas,
        private StatusRepository $statusRepo,
        private StatusUsuarioRepository $statusUsuarioRepo,
    ) {}

    /**
     * {@inheritdoc}
     * A execucao envolve buscar dados na API externa e, em seguida, enriquecer e filtrar
     * esses dados com informacoes do banco de dados local, como status e ativacao.
     */
    public function fetch(FilterDTO $filters, PaginationDTO $pg, string $token, ?string $userUuid): PaginatedResult
    {
        // 1) Busca os dados brutos na API externa com os filtros e a paginacao fornecidos.
        [$rawData, $lastPage, $total] = $this->external->fetchByFilters(
            $filters->contatosParams,
            $pg->page,
            $pg->perPage,
            $token
        );

        $defaultStatusId = $this->statusRepo->idByTipo('Não Preenchido');

        // 2) Mapeia, normaliza e filtra os resultados.
        $mapped = collect($rawData)->map(function (array $item) use ($userUuid, $defaultStatusId) {
            // Desmascara o CPF para uso interno.
            $cpf = Cpf::unmask($item['cpf_cnpj'] ?? '');
            if (! $cpf) {
                return null; // Ignora itens sem CPF, pois nao podem ser relacionados.
            }

            // Verifica se existe uma carteirinha ativa localmente para este CPF.
            $carteirinha = $this->carteirinhas->findActiveByCpf($cpf);

            // Se nao existir, cria com dados basicos e status "Não Preenchido".
            if (! $carteirinha) {
                $values = array_filter([
                    'id_usuario_logado' => $userUuid,
                    'municipio_id' => data_get($item, 'municipio.id') ?? data_get($item, 'municipio_id'),
                    'uf_id' => data_get($item, 'estado.id') ?? data_get($item, 'estado_id'),
                    'cargo_id' => $this->resolveCargoId($item),
                ], fn ($v) => $v !== null);

                $id = $this->carteirinhas->upsertCarteirinha(['cpf' => $cpf], $values);
                $carteirinha = $this->carteirinhas->findActiveByCpf($cpf)
                    ?: (object) ['id' => $id, 'updated_at' => now()];

                $su = $defaultStatusId
                    ? $this->statusUsuarioRepo->createStatusUsuario($carteirinha->id, $defaultStatusId, $userUuid)
                    : null;
            } else {
                // Obtem o ultimo status; se nao houver, cria "Não Preenchido".
                $su = $carteirinha->latestStatusWithTipo();
                if (! $su && $defaultStatusId) {
                    $su = $this->statusUsuarioRepo->createStatusUsuario(
                        carteirinhaId: $carteirinha->id,
                        statusId: $defaultStatusId,
                        usuarioLogado: $userUuid
                    );
                }
            }

            $updatedRef = $su->updated_at ?? $carteirinha->updated_at ?? now();

            $item['status'] = [
                'status' => $su->status_tipo ?? 'Não Preenchido',
                'data_alteracao' => $this->formatDate($updatedRef),
                '_sort_updated_' => $this->normalizeSortDate($updatedRef),
            ];
            $item['id'] = $carteirinha->id ?? null;

            return $item;
        })
            ->filter() // Remove os itens nulos (ignorados).
            ->sortByDesc('status._sort_updated_') // Ordena pelos status mais recentes.
            ->map(function ($i) {
                unset($i['status']['_sort_updated_']); // Remove a chave de ordenacao temporaria.

                return $i;
            })
            ->values()
            ->all();

        // 4) Ajusta a paginacao caso nao venha nenhum resultado apos a filtragem
        if (count($mapped) === 0) {
            if ($pg->page === 1) {
                $total = 0;
                $lastPage = 1;
                $page = 1;
            } else {
                $total = max(0, ($pg->page - 1) * $pg->perPage);
                $lastPage = max(1, (int) ceil($total / $pg->perPage));
                $page = min($pg->perPage, $lastPage);
            }
        } else {
            $page = $pg->page;
        }

        // 5) Retorna o resultado paginado e formatado.
        return new PaginatedResult($mapped, $page, $lastPage, $total, $pg->perPage);
    }

    /**
     * Normaliza datas usadas na ordenacao, retornando o timestamp em string.
     */
    private function normalizeSortDate(mixed $value): string
    {
        try {
            return Carbon::parse($value)->toDateTimeString();
        } catch (\Throwable) {
            return now()->toDateTimeString();
        }
    }

    /**
     * Formata a data para exibicao (d/m/Y).
     */
    private function formatDate(mixed $value): ?string
    {
        try {
            return Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve o id de cargo a partir do payload externo.
     */
    private function resolveCargoId(array $item): ?int
    {
        $candidates = [
            data_get($item, 'cargo.id'),
            data_get($item, 'cargo_id'),
            data_get($item, 'naturezas.0.id'),
        ];

        foreach ($candidates as $id) {
            if (! is_null($id)) {
                return (int) $id;
            }
        }

        return null;
    }
}
