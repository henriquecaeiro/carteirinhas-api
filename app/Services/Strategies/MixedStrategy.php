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
 * Implementa a estrategia de busca de carteirinhas que combina filtros internos e externos.
 * Esta estrategia e utilizada quando a consulta do usuario requer a aplicacao de filtros
 * tanto na API externa (ex: dados de contato) quanto no banco de dados local (ex: status).
 */
final class MixedStrategy implements CarteirinhaFetcherStrategy
{
    /**
     * @param  ApiRepository  $external  Repositorio para chamadas a API externa.
     * @param  CarteirinhasRepository  $carteirinhas  Repositorio para acesso aos dados locais de carteirinhas.
     * @param  StatusRepository  $statusRepo  Repositorio para acesso aos dados de status.
     */
    public function __construct(
        private ApiRepository $external,
        private CarteirinhasRepository $carteirinhas,
        private StatusRepository $statusRepo,
        private StatusUsuarioRepository $statusUsuarioRepo
    ) {}

    /**
     * {@inheritdoc}
     * A logica consiste em buscar os dados na API externa, enriquecê-los com informacoes
     * locais e, em seguida, aplicar os filtros internos e a ordenacao.
     */
    public function fetch(FilterDTO $filters, PaginationDTO $pg, string $token, ?string $userUuid): PaginatedResult
    {
        // 1) Busca inicial na primeira página para obter paginação da API externa.
        $chunkSize = (int) min(100, max($pg->perPage, 50)); // menos chamadas externas
        [$firstPageData, $externalLastPage] = $this->external->fetchByFilters(
            $filters->contatosParams,
            1,
            $chunkSize,
            $token
        );

        $statusFilter = (int) ($filters->myParams['status'] ?? 0);
        $dateFilter = $filters->myParams['data_alteracao'] ?? null;
        $dateFilterAt = $dateFilter ? Carbon::createFromFormat('d/m/Y', $dateFilter) : null;

        // 2) Obtem o ID do status padrao "Não Preenchido" para uso posterior.
        $defaultStatusId = $this->statusRepo->idByTipo('Não Preenchido');

        $mapAndFilter = function (array $raw) use ($userUuid, $defaultStatusId, $statusFilter, $dateFilterAt) {
            return collect($raw)->map(function (array $item) use ($userUuid, $defaultStatusId, $statusFilter, $dateFilterAt) {
                $cpf = Cpf::unmask($item['cpf_cnpj'] ?? '');
                if (! $cpf) {
                    return null; // Ignora itens sem CPF.
                }

                $carteirinha = $this->carteirinhas->findActiveByCpf($cpf);

                // Se há filtro de status e não existe carteirinha, pula para o próximo item.
                if (! $carteirinha && $statusFilter) {
                    return null;
                }

                // Se nao existir, cria com status "Não Preenchido".
                if (! $carteirinha && ! $statusFilter) {
                    $values = array_filter([
                        'id_usuario_logado' => $userUuid,
                        'municipio_id' => data_get($item, 'municipio.id') ?? data_get($item, 'municipio_id'),
                        'uf_id' => data_get($item, 'estado.id') ?? data_get($item, 'estado_id'),
                        'cargo_id' => $this->resolveCargoId($item),
                    ], fn ($v) => $v !== null);

                    $id = $this->carteirinhas->upsertCarteirinha(['cpf' => $cpf], $values);
                    $carteirinha = $this->carteirinhas->findActiveByCpf($cpf)
                        ?: (object) ['id' => $id, 'updated_at' => now()];
                }

                $carteirinhaId = $carteirinha->id ?? null;
                $su = $carteirinhaId ? $this->carteirinhas->latestStatusWithTipo($carteirinhaId) : null;

                // Se nao houver status, cria um novo com o status "Não Preenchido" somente quando não há filtro de status.
                if (! $su && $defaultStatusId && $statusFilter === 0) {
                    if ($carteirinhaId) {
                        $su = $this->statusUsuarioRepo->createStatusUsuario(
                            carteirinhaId: $carteirinhaId,
                            statusId: $defaultStatusId,
                            usuarioLogado: $userUuid
                        );
                    }
                }

                $updatedRef = $su->updated_at ?? ($carteirinha->updated_at ?? now());

                // Aplica filtros locais (status e data) sobre o ultimo status encontrado/criado.
                if ($statusFilter > 0 && (int) ($su->status_id ?? 0) !== $statusFilter) {
                    return null;
                }

                if ($dateFilterAt && ! Carbon::parse($updatedRef)->isSameDay($dateFilterAt)) {
                    return null;
                }

                // Anexa as informacoes de status e chaves temporarias.
                $item['status'] = [
                    'status' => $su->status_tipo ?? 'Não Preenchido',
                    'data_alteracao' => $this->formatDate($updatedRef),
                    '_sort_updated_' => $this->normalizeSortDate($updatedRef),
                ];
                $item['id'] = $carteirinhaId;
                $item['_dedupe_key_'] = $cpf;

                return $item;
            })
                ->filter() // Remove os itens nulos.
                ->values()
                ->all();
        };

        $items = [];
        $seen = [];
        $filteredCount = 0;
        $offset = ($pg->page - 1) * $pg->perPage;

        $appendFiltered = function (array $list) use (&$items, &$seen, &$filteredCount, $offset, $pg) {
            foreach ($list as $item) {
                $key = $item['_dedupe_key_'] ?? null;
                if ($key && isset($seen[$key])) {
                    continue;
                }
                if ($key) {
                    $seen[$key] = true;
                }

                $filteredCount++;

                // Apenas coleta os itens da página pedida.
                if ($filteredCount <= $offset) {
                    continue;
                }
                if (count($items) < $pg->perPage) {
                    $items[] = $item;
                }
            }
        };

        // Processa a primeira página.
        $appendFiltered($mapAndFilter($firstPageData));

        // Avança pelas próximas páginas até preencher o perPage ou esgotar.
        $pageIdx = 2;
        while (count($items) < $pg->perPage && $pageIdx <= $externalLastPage) {
            [$raw] = $this->external->fetchByFilters(
                $filters->contatosParams,
                $pageIdx,
                $chunkSize,
                $token
            );
            $appendFiltered($mapAndFilter($raw));
            $pageIdx++;
        }

        // Ordena a página coletada por data de status (mais recentes primeiro).
        usort($items, function ($a, $b) {
            return strcmp($b['status']['_sort_updated_'] ?? '', $a['status']['_sort_updated_'] ?? '');
        });

        $items = array_map(function ($i) {
            unset($i['status']['_sort_updated_'], $i['_dedupe_key_']);

            return $i;
        }, $items);

        $totalFiltered = $filteredCount;
        $lastPage = $totalFiltered > 0 ? (int) ceil($totalFiltered / $pg->perPage) : 1;
        $currentPage = $totalFiltered > 0 ? min($pg->page, $lastPage) : 1;

        // Retorna o resultado paginado e formatado.
        return new PaginatedResult($items, $currentPage, $lastPage, $totalFiltered, $pg->perPage);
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
