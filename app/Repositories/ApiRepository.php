<?php

namespace App\Repositories;

use App\Exceptions\ExternalApiException;
use App\Support\Cpf;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Repositório para interação com a API externa.
 *
 * Esta classe encapsula toda a lógica de comunicação com a API externa,
 * incluindo autenticação, tratamento de erros e formatação de requisições
 * e respostas. Atua como uma camada de abstração para os serviços da aplicação.
 */
final class ApiRepository
{
    /**
     * URL base da API externa.
     */
    private string $base;

    /**
     * Construtor do ApiRepository.
     *
     * Inicializa a URL base da API externa a partir da configuração da aplicação.
     */
    public function __construct()
    {
        $this->base = rtrim((string) config('services.people_api.base_url'), '/');

        if ($this->base === '') {
            throw new \LogicException('A URL da API externa não foi configurada.');
        }
    }

    /**
     * Busca carteiras na API externa com base em filtros, paginação e token de autenticação.
     *
     * @param  array<string,mixed>  $filters  Filtros a serem aplicados na busca (ex: municipio_nome, cargo, cpf).
     * @param  int  $page  Número da página a ser retornada.
     * @param  int  $perPage  Quantidade de itens por página.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array{0:array,1:int,2:int} Um array contendo os dados, a última página e o total de itens.
     */
    public function fetchByFilters(array $filters, int $page, int $perPage, string $token): array
    {
        $query = [
            'page' => $page,
            'perpage' => $perPage,
        ];

        foreach ($filters as $field => $value) {
            if ($value === '' || $value === null) {
                continue;
            }

            if ($field === 'cpf') {
                $query['cpf_cnpj'] = Cpf::mask($value);

                continue;
            }

            $query[$field] = $value;
        }

        $resp = Http::withToken($token)
            ->acceptJson()
            ->get("{$this->base}/pessoas/carteira/filtros", $query);
        $this->ensureSuccessful($resp, 'consultar pessoas por filtros');

        return [
            $resp->json('data', []),
            (int) $resp->json('last_page', 1),
            (int) $resp->json('total', 0),
        ];
    }

    /**
     * Realiza múltiplas buscas de carteiras por CPF na API externa de forma paralela.
     *
     * @param  iterable<string>  $cpfs  Uma coleção de CPFs a serem buscados.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,array> Um array associativo onde a chave é o CPF e o valor é o primeiro item da API encontrado.
     */
    public function poolByCpf(iterable $cpfs, string $token): array
    {
        $urlBase = "{$this->base}/pessoas/carteira/filtros";
        $responses = \Illuminate\Support\Facades\Http::pool(function ($pool) use ($cpfs, $token, $urlBase) {
            foreach ($cpfs as $cpf) {
                $pool->as($cpf)
                    ->withToken($token)->acceptJson()->retry(2, 100)->timeout(8)
                    ->get($urlBase, ['cpf_cnpj' => Cpf::mask($cpf), 'perpage' => 1, 'page' => 1]);
            }
        });

        $out = [];
        foreach ($cpfs as $cpf) {
            $resp = $responses[$cpf] ?? null;
            if (! $resp || ! $resp->successful()) {
                continue;
            }
            $item = $resp->json('data.0');
            if ($item) {
                $out[$cpf] = $item;
            }
        }

        return $out;
    }

    /**
     * Busca uma carteira filtrada por CPF na API externa.
     *
     * @param  string  $cpfMasked  CPF com máscara (ex: 000.000.000-00).
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,mixed> Os dados da carteira encontrada ou um array vazio.
     */
    public function findCarteiraByCpf(string $cpfMasked, string $token): array
    {
        $url = "{$this->base}/pessoas/carteira/filtros";
        $resp = Http::withToken($token)->acceptJson()->get($url, [
            'cpf_cnpj' => $cpfMasked,
        ]);

        $this->ensureSuccessful($resp, 'consultar carteirinha por CPF');

        return $resp->json() ?? [];
    }

    /**
     * Lista carteiras marcadas como "impressa" na API externa.
     *
     * @param  int  $page  Número da página a ser retornada.
     * @param  int  $perPage  Quantidade de itens por página.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array{data: array<int, array<string,mixed>>, last_page?: int, current_page?: int, total?: int}|array Os dados das carteiras impressas ou um array vazio.
     */
    public function listCarteirasImpressa(int $page, int $perPage, string $token): array
    {
        $url = "{$this->base}/pessoas/carteira/impressa";
        $resp = Http::withToken($token)
            ->acceptJson()
            ->retry(2, 200)
            ->timeout(15)
            ->get($url, [
                'page' => $page,
                // Envia ambos os formatos para compatibilidade com APIs legadas.
                'perpage' => $perPage,
                'per_page' => $perPage,
            ]);

        $this->ensureSuccessful($resp, 'listar carteirinhas para impressão');

        return $resp->json() ?? ['data' => []];
    }

    /**
     * Atualiza os dados de uma pessoa na API externa.
     *
     * @param  string  $uuid  UUID da pessoa a ser atualizada.
     * @param  array<string,mixed>  $payload  Os dados a serem enviados para atualização.
     * @param  string  $token  Token de autenticação Bearer.
     */
    public function updatePerson(string $uuid, array $payload, string $token): void
    {
        $resp = Http::withToken($token)->acceptJson()->put("{$this->base}/pessoas/{$uuid}", $payload);
        $this->ensureSuccessful($resp, 'atualizar pessoa');
    }

    /**
     * Obtém os dados de uma pessoa na API externa pelo seu UUID.
     *
     * @param  string  $uuid  UUID da pessoa a ser buscada.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,mixed> Os dados da pessoa encontrada ou um array vazio.
     */
    public function getPersonByUuid(string $uuid, string $token): array
    {
        $resp = Http::withToken($token)->acceptJson()->get("{$this->base}/pessoas/{$uuid}");
        $this->ensureSuccessful($resp, 'consultar pessoa por UUID');

        return $resp->json() ?? [];
    }

    /**
     * Ativa a carteira de uma pessoa na API externa.
     *
     * @param  string  $uuid  UUID da pessoa cuja carteira será ativada.
     * @param  string  $token  Token de autenticação Bearer.
     */
    public function activateCarteira(string $uuid, string $token): void
    {
        $resp = Http::withToken($token)->acceptJson()->put("{$this->base}/pessoas/carteira/{$uuid}");
        $this->ensureSuccessful($resp, 'ativar carteirinha');
    }

    /**
     * Busca pessoa por CPF (com máscara) na API externa.
     * Retorna a lista vinda da API (pode ser vazia).
     *
     * @param  string  $cpfMasked  Ex.: 000.000.000-00
     * @return array<int, mixed>
     */
    public function findPersonByCpf(string $cpfMasked, string $token): array
    {
        $resp = Http::withToken($token)->acceptJson()
            ->get("{$this->base}/pessoas", ['cpf_cnpj' => $cpfMasked]);

        $this->ensureSuccessful($resp, 'consultar pessoa por CPF');

        // A API pode retornar um array de itens ou um objeto; padronizamos para array.
        $json = $resp->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Cria pessoa na API externa.
     * Retorna o payload completo para capturar, por exemplo, pessoa.uuid.
     *
     * @param  array<string,mixed>  $payload  Os dados da pessoa a serem criados.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,mixed> O payload completo da pessoa criada, incluindo seu UUID.
     */
    public function createPerson(array $payload, string $token): array
    {
        $resp = Http::withToken($token)->acceptJson()
            ->post("{$this->base}/pessoas", $payload);

        $this->ensureSuccessful($resp, 'criar pessoa');

        return $resp->json() ?? [];
    }

    /**
     * Retorna a descrição do estado a partir do ID.
     * GET /list/estados
     *
     * @param  int  $ufId  ID da Unidade Federativa (UF).
     * @return ?string A descrição do estado ou null se não encontrado ou erro.
     */
    public function estadoDescricaoById(int $ufId): ?string
    {
        $resp = Http::acceptJson()->get("{$this->base}/list/estados");
        if (! $resp->successful()) {
            return null;
        }
        $items = $resp->json() ?? [];
        $match = collect($items)->firstWhere('id', $ufId);

        return is_array($match) ? ($match['descricao'] ?? null) : null;
    }

    /**
     * Retorna a descrição do município a partir do UF e do ID do município.
     * GET /list/municipios/{ufId}
     *
     * @param  int  $ufId  ID da Unidade Federativa (UF).
     * @param  int  $municipioId  ID do município.
     * @return ?string A descrição do município ou null se não encontrado ou erro.
     */
    public function municipioDescricaoByUfAndId(int $ufId, int $municipioId): ?string
    {
        $resp = Http::acceptJson()->get("{$this->base}/list/municipios/{$ufId}");
        if (! $resp->successful()) {
            return null;
        }
        $items = $resp->json() ?? [];
        $match = collect($items)->firstWhere('id', $municipioId);

        return is_array($match) ? ($match['descricao'] ?? null) : null;
    }

    /**
     * Atualiza os dados de uma pessoa na API externa.
     *
     * @param  string  $uuid  UUID da pessoa a ser atualizada.
     * @param  array<string,mixed>  $payload  Os dados a serem enviados para atualização.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,mixed> Os dados da pessoa atualizada ou um array vazio.
     */
    public function updatePessoa(string $uuid, array $payload, string $token): array
    {
        $resp = Http::withToken($token)
            ->acceptJson()
            ->put("{$this->base}/pessoas/{$uuid}", $payload);

        $this->ensureSuccessful($resp, 'atualizar pessoa');

        return $resp->json() ?? [];
    }

    /**
     * Retorna a árvore de naturezas filtrando por "Governo Municipal" da API externa.
     *
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,mixed> Os dados das naturezas ou um array vazio.
     */
    public function getNaturezasGovernoMunicipal(string $token): array
    {
        $resp = Http::baseUrl($this->base)
            ->withToken($token)
            ->acceptJson()
            ->get('naturezas', ['search' => 'Governo Municipal']);

        $this->ensureSuccessful($resp, 'consultar naturezas');

        return $resp->json() ?? [];
    }

    /**
     * Retorna dados do município, incluindo informações do prefeito se `comPrefeito` for 1.
     *
     * @param  int  $municipioId  ID do município.
     * @param  string  $token  Token de autenticação Bearer.
     * @return array<string,mixed> Os dados do município ou um array vazio.
     */
    public function getMunicipioWithPrefeito(int $municipioId, string $token): array
    {
        $resp = Http::baseUrl($this->base)
            ->withToken($token)
            ->acceptJson()
            ->get("list/municipio/{$municipioId}", ['comPrefeito' => 1]);

        $this->ensureSuccessful($resp, 'consultar município');

        return $resp->json() ?? [];
    }

    private function ensureSuccessful(Response $response, string $operation): void
    {
        if (! $response->successful()) {
            throw ExternalApiException::forOperation($operation, $response->status());
        }
    }
}
