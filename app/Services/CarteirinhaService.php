<?php

namespace App\Services;

use App\DTOs\Carteirinha\BulkDTO;
use App\DTOs\Carteirinha\DestroyDTO;
use App\DTOs\Carteirinha\ExternaDTO;
use App\DTOs\Carteirinha\FilterDTO;
use App\DTOs\Carteirinha\GetByUuidDTO;
use App\DTOs\Carteirinha\GetPhotoDTO;
use App\DTOs\Carteirinha\PaginationDTO;
use App\DTOs\Carteirinha\PrintDTO;
use App\DTOs\Carteirinha\ShowDTO;
use App\DTOs\Carteirinha\StoreDTO;
use App\DTOs\Carteirinha\UpdateDTO;
use App\Enums\CardStatus;
use App\Repositories\ApiRepository;
use App\Repositories\CarteirinhasRepository;
use App\Repositories\StatusRepository;
use App\Repositories\StatusUsuarioRepository;
use App\Services\Strategies\ApiStrategy;
use App\Services\Strategies\CarteirinhaFetcherStrategy;
use App\Services\Strategies\LocalStrategy;
use App\Services\Strategies\MixedStrategy;
use App\Services\Strategies\NoFiltersStrategy;
use App\Services\Strategies\PaginatedResult;
use App\Support\Cpf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Orquestra os casos de uso relacionados à entidade Carteirinha.
 * Esta classe atua como um ponto central para a lógica de negócio, decidindo a estratégia
 * de busca apropriada com base nos filtros fornecidos e retornando um resultado paginado.
 * Também lida com a criação, atualização, visualização e exclusão de carteirinhas.
 */
class CarteirinhaService
{
    /**
     * Status considerados quando o filtro da impressão em massa é "Todo".
     */
    private const BULK_TODO_STATUSES = [
        CardStatus::PRINTED->value,
        CardStatus::COMPLETED->value,
    ];

    public function __construct(
        private ApiRepository $api,
        private CarteirinhasRepository $carteirinhas,
        private StatusUsuarioRepository $statusUsuario,
        private StatusRepository $statusRepo,
    ) {}

    /**
     * Executa o caso de uso principal de listagem e pesquisa de carteirinhas.
     * Aplica regras de negócio e delega a execução para a estratégia apropriada.
     *
     * @param  FilterDTO  $filters  DTO com os filtros de pesquisa.
     * @param  PaginationDTO  $pagination  DTO com os dados de paginação.
     * @param  string  $token  Token Bearer para autenticação na API externa.
     * @param  string|null  $userUuid  UUID do usuário logado para fins de auditoria.
     */
    public function index(FilterDTO $filters, PaginationDTO $pagination, string $token, ?string $userUuid): PaginatedResult
    {
        $strategy = $this->resolveStrategy($filters);

        return $strategy->fetch($filters, $pagination, $token, $userUuid);
    }

    /**
     * Resolve qual estratégia de busca utilizar com base na combinação de filtros.
     *
     * @param  FilterDTO  $filters  DTO com os filtros de pesquisa.
     * @return CarteirinhaFetcherStrategy A estratégia de busca apropriada.
     */
    private function resolveStrategy(FilterDTO $filters): CarteirinhaFetcherStrategy
    {
        // Se há filtros da API externa e não há filtros locais.
        if ($filters->hasContatos() && ! $filters->hasMy()) {
            return new ApiStrategy($this->api, $this->carteirinhas, $this->statusRepo, $this->statusUsuario);
        }

        // Se não há filtros da API externa e há filtros locais (status/data).
        if (! $filters->hasContatos() && $filters->hasMy()) {
            return new LocalStrategy($this->api, $this->carteirinhas, $this->statusUsuario);
        }

        // Se há uma combinação de filtros locais e externos.
        if ($filters->hasContatos() && $filters->hasMy()) {
            return new MixedStrategy($this->api, $this->carteirinhas, $this->statusRepo, $this->statusUsuario);
        }

        // Se nenhum filtro for aplicado, utiliza a estratégia padrão que pagina por data de atualização.
        return new NoFiltersStrategy($this->api, $this->carteirinhas, $this->statusUsuario);
    }

    /**
     * Executa o caso de uso de criação de carteirinha.
     * - Consulta/cria/atualiza a pessoa na API externa.
     * - Ativa a carteira na API externa.
     * - Persiste/atualiza a carteirinha local.
     * - Grava o status "Concluído".
     * - Salva a foto (base64), se fornecida.
     *
     * @param  StoreDTO  $dto  DTO com os dados para a criação.
     * @return array<string,mixed> Payload para o `StoreResource`.
     */
    public function store(StoreDTO $dto): array
    {
        $payload = [
            'nome_razao' => $dto->nome,
            'cpf_cnpj' => Cpf::mask($dto->cpfDigits),
            'dt_nascimento' => $dto->nascimentoYmd ? Carbon::parse($dto->nascimentoYmd)->format('d/m/Y') : null, // Formato Y-m-d
            'sexo' => $dto->sexo,
            'municipio_id' => $dto->municipio,
            'estado_id' => $dto->uf,
            'partido_id' => $dto->partidoId,
            'celular' => ['valor' => $dto->telefone, 'autorizar_contato' => true],
            'email' => ['valor' => $dto->email,    'autorizar_contato' => true],
            'tipo_pessoa_id' => 1,
            'naturezas' => [[
                'pivot' => [
                    'uuid' => $dto->cargoUuid,
                    'natureza_id' => $dto->cargo,
                    'municipio_id' => $dto->municipio,
                    'estado_id' => $dto->uf,
                    'dt_inicio' => null,
                    'dt_fim' => null,
                    'justificativa_id' => $dto->justificativa,
                ],
            ]],
        ];

        $cpfMasked = Cpf::mask($dto->cpfDigits);
        $found = $this->api->findPersonByCpf($cpfMasked, $dto->token);

        $pessoaUuid = null;
        $createdPerson = false;
        $externalUpdated = false;

        if (empty($found)) {
            // 2.a) Se não encontrada, cria uma nova pessoa.
            $respCreate = $this->api->createPerson($payload, $dto->token);
            $pessoaUuid = data_get($respCreate, 'pessoa.uuid');
            if (! $pessoaUuid) {
                throw new \DomainException('Falha ao criar pessoa na API externa.', 502);
            }
            $createdPerson = true;

        } else {
            // 2.b) Se encontrada, atualiza a primeira ocorrência.
            $pessoaUuid = data_get($found, '0.uuid');
            if (! $pessoaUuid) {
                throw new \DomainException('Resposta inválida da API externa (uuid ausente).', 502);
            }
            $this->api->updatePerson($pessoaUuid, $payload, $dto->token);
            $externalUpdated = true;
        }

        $this->api->activateCarteira($pessoaUuid, $dto->token);

        // Carteirinha, status e foto precisam ser persistidos como uma única operação local.
        $statusCreated = false;
        $fotoSaved = false;

        $carteirinhaId = DB::transaction(function () use ($dto, &$statusCreated, &$fotoSaved) {
            // 4.1) Realiza o "upsert" da carteirinha local.
            $carteirinhaId = $this->carteirinhas->upsertCarteirinha(
                where: ['cpf' => $dto->cpfDigits],
                values: [
                    'id_usuario_logado' => $dto->userUuid,
                    'validade' => $dto->validadeAt, // Formato Y-m-d H:i:s
                ]
            );

            // 4.2) Cria o status "Concluído", utilizando a data de emissão se fornecida.
            $statusId = DB::table('status')->where('tipo', CardStatus::COMPLETED->value)->value('id');
            if ($statusId) {
                DB::table('status_usuario')->insert([
                    'id_carteirinha' => $carteirinhaId,
                    'id_status' => $statusId,
                    'id_usuario_logado' => $dto->userUuid,
                    'updated_at' => $dto->emissaoAt ?? now(),
                    'created_at' => now(),
                ]);
                $statusCreated = true;
            }

            // 4.3) Salva a foto (base64), se fornecida.
            if ($dto->fotoBase64) {
                $this->carteirinhas->saveFotoBase64($carteirinhaId, $dto->fotoBase64, $dto->userUuid);
                $fotoSaved = true;
            }

            return $carteirinhaId;
        });

        return [
            'pessoa_uuid' => $pessoaUuid,
            'carteirinha_id' => $carteirinhaId,
            'created_person' => $createdPerson,
            'external_updated' => $externalUpdated,
            'carteira_ativada' => true,
            'status_created' => $statusCreated,
            'foto_saved' => $fotoSaved,
        ];
    }

    /**
     * Monta os detalhes da carteirinha por CPF, cruzando dados da API externa com a base local.
     *
     * @param  ShowDTO  $dto  DTO com o ID ou CPF para a busca.
     * @return array<string,mixed> Payload para o `ShowResource`.
     */
    public function show(ShowDTO $dto): array
    {
        $cpfDigits = $dto->cpfDigits;
        $carteirinhaId = null;

        if (! $cpfDigits) {
            if (! $dto->carteirinhaId) {
                throw new \DomainException('Informe um CPF ou ID para consulta.', 422);
            }

            $carteirinhaId = $dto->carteirinhaId;
            $cpfDigits = $this->carteirinhas->cpfById($carteirinhaId);
            if (! $cpfDigits) {
                throw new \DomainException('Carteirinha não encontrada para o ID informado.', 404);
            }
        } else {
            $carteirinhaId = $this->carteirinhas->idByCpf($cpfDigits);
            if (! $carteirinhaId) {
                throw new \DomainException('Carteirinha não encontrada para o CPF informado.', 404);
            }
        }

        return $this->buildShowPayload($cpfDigits, $carteirinhaId, $dto->token);
    }

    /**
     * Monta o payload padronizado do detalhe da carteirinha a partir de um CPF.
     *
     * @param  string  $cpfDigits  CPF sem máscara.
     * @param  int|null  $carteirinhaId  ID da carteirinha já resolvido (opcional).
     * @param  string  $token  Token Bearer para autenticação na API externa.
     * @return array<string,mixed>
     */
    private function buildShowPayload(string $cpfDigits, ?int $carteirinhaId, string $token): array
    {
        $maskedCpf = Cpf::mask($cpfDigits);

        // Consulta a API externa pela carteira, utilizando o CPF mascarado.
        $resp = $this->api->findCarteiraByCpf($maskedCpf, $token);
        $ext = $this->firstFromApi($resp); // Normaliza a resposta da API.

        // Busca dados locais como ID da carteirinha, status, foto e validade.
        $carteirinhaId = $carteirinhaId ?? $this->carteirinhas->idByCpf($cpfDigits);

        $statusLast = null;
        $dataAlteracao = null;
        if ($carteirinhaId) {
            $statusLast = $this->statusRepo->latestTipoAndDateByCarteirinhaId($carteirinhaId);
            if ($statusLast) {
                $dataAlteracao = Carbon::parse($statusLast['updated_at'])->format('Y-m-d');
            }
        }

        $fotoPath = $this->carteirinhas->photoPathByCarteirinhaId($carteirinhaId);
        $photoUrl = $fotoPath
            ? asset('storage/'.$fotoPath)
            : asset('storage/files/foto/default.png');

        $validade = $this->carteirinhas->validadeByCpf($cpfDigits);
        $validade = $validade ? Carbon::parse($validade)->format('Y-m-d') : null;

        $nascimentoRaw = data_get($ext, 'dt_nascimento');
        $nascimento = null;
        if ($nascimentoRaw) {
            try {
                $nascimento = Carbon::createFromFormat('d/m/Y', $nascimentoRaw)->format('Y-m-d');
            } catch (\Throwable $e) {
                $nascimento = Carbon::parse($nascimentoRaw)->format('Y-m-d');
            }
        }

        // Monta o payload final padronizado.
        return [
            'uuid' => data_get($ext, 'uuid'),
            'name' => data_get($ext, 'nome_razao'),
            'cpf' => $maskedCpf,
            'photo_url' => $photoUrl,
            'nascimento' => $nascimento,
            'validade' => $validade,
            'cargo' => data_get($ext, 'cargo'),
            'partido' => data_get($ext, 'partido.sigla'),
            'email' => data_get($ext, 'email.0.valor', data_get($ext, 'email.valor')),
            'celular' => data_get($ext, 'celular.0.valor', data_get($ext, 'celular.valor')),
            'sex' => data_get($ext, 'sexo'),
            'uf' => data_get($ext, 'municipio.sigla_uf'),
            'municipio' => data_get($ext, 'municipio.descricao'),
            'emissao' => $dataAlteracao,
            'status' => $statusLast['tipo'] ?? null,
        ];
    }

    /**
     * Normaliza a resposta da API, extraindo o primeiro item de um resultado que pode ser um objeto ou uma lista.
     *
     * @param  array<string,mixed>  $payload  A resposta da API.
     * @return array<string,mixed>|null O primeiro item da resposta ou nulo.
     */
    private function firstFromApi(array $payload): ?array
    {
        // Tenta obter o primeiro item de `data.0`.
        $d0 = data_get($payload, 'data.0');
        if (is_array($d0)) {
            return $d0;
        }

        // Se `data` for uma lista, pega o primeiro elemento.
        $data = data_get($payload, 'data');
        if (is_array($data) && array_is_list($data) && isset($data[0]) && is_array($data[0])) {
            return $data[0];
        }

        // Se o payload já for um item (sem a chave `data`), retorna o próprio payload.
        if (is_array($payload) && ! isset($payload['data'])) {
            return $payload;
        }

        return null;
    }

    /**
     * Retorna a URL pública da foto da carteirinha, com fallback para uma imagem padrão.
     *
     * @param  GetPhotoDTO  $dto  DTO com o CPF para a busca.
     * @return string A URL da foto.
     */
    public function getPhoto(GetPhotoDTO $dto): string
    {
        $carteirinhaId = $this->carteirinhas->idByCpf($dto->cpfDigits);

        $fotoPath = $this->carteirinhas->photoPathByCarteirinhaId($carteirinhaId);

        return $fotoPath
            ? asset('storage/'.$fotoPath)
            : asset('storage/files/foto/default.png');
    }

    /**
     * Retorna foto (URL) e emissao (dd/mm/aaaa) de uma carteirinha via CPF.
     *
     * @param  ExternaDTO  $dto  DTO com o CPF para a busca.
     * @return array{foto:string|null, emissao:string|null}
     */
    public function externa(ExternaDTO $dto): array
    {
        $carteirinha = $this->carteirinhas->findActiveByCpf($dto->cpfDigits);
        if (! $carteirinha) {
            throw new \DomainException('Carteirinha nao encontrada para o CPF informado.', 404);
        }

        $fotoPath = $this->carteirinhas->photoPathByCarteirinhaId($carteirinha->id ?? null);
        $photoUrl = $fotoPath
            ? asset('storage/'.$fotoPath)
            : asset('storage/files/foto/default.png');

        $emissao = $carteirinha->created_at
            ? Carbon::parse($carteirinha->created_at)->format('d/m/Y')
            : null;

        return [
            'foto' => $photoUrl,
            'emissao' => $emissao,
        ];
    }

    /**
     * Executa uma busca em massa de carteirinhas, aplicando filtros e paginação.
     *
     * @param  BulkDTO  $dto  DTO com os parâmetros para a busca em massa.
     * @return PaginatedResult Um resultado paginado com os itens encontrados.
     */
    public function bulk(BulkDTO $dto): PaginatedResult
    {
        $perPage = 10;
        $page = $dto->page;

        // O lote considera o último status registrado, não qualquer ocorrência no histórico.
        $statusConcluidoId = $this->statusRepo->idByTipo(CardStatus::COMPLETED->value);
        if (! $statusConcluidoId) {
            return new PaginatedResult(
                items: [],
                currentPage: $page,
                lastPage: 1,
                total: 0,
                perPage: $perPage
            );
        }

        [$cpfs, $totalCnt] = $this->carteirinhas->cpfsByLastStatusFiltered(
            ['status' => $statusConcluidoId],
            $page,
            $perPage
        );
        $lastPageFiltered = (int) ceil(max(0, $totalCnt) / max(1, $perPage));

        $items = [];
        foreach ($cpfs as $cpfDigits) {
            $resp = $this->api->findCarteiraByCpf(Cpf::mask($cpfDigits), $dto->token);
            $ext = $this->firstFromApi($resp);
            if (! $ext) {
                continue;
            }
            $cargo = data_get($ext, 'cargo');
            if ($cargo === null || $cargo === '') {
                $cargo = data_get($ext, 'naturezas.0.descricao');
            }
            $items[] = [
                'uuid' => data_get($ext, 'uuid'),
                'cpf' => $cpfDigits,
                'nome' => data_get($ext, 'nome_razao'),
                'cargo' => $cargo ?: null,
                'estado' => data_get($ext, 'estado.sigla'),
                'municipio' => data_get($ext, 'municipio.descricao'),
            ];
        }

        return new PaginatedResult(
            items: $items,
            currentPage: $page,
            lastPage: $lastPageFiltered,
            total: $totalCnt,
            perPage: $perPage
        );
    }

    /**
     * Normaliza o filtro de status para a busca em massa.
     *
     * "Todo" deve incluir apenas status finalizados (Impresso/Concluído).
     * "todos" continua significando sem filtro de status (somente ativos).
     */
    private function resolveBulkStatusFilter(string $status): array|string|null
    {
        $normalized = mb_strtolower(trim($status));
        if ($normalized === '') {
            return CardStatus::COMPLETED->value;
        }

        if ($normalized === 'todo') {
            return self::BULK_TODO_STATUSES;
        }

        if ($normalized === 'todos') {
            return null;
        }

        return $status;
    }

    /**
     * Atualiza o status de uma carteirinha para "Impresso".
     *
     * @param  PrintDTO  $dto  DTO com o CPF da carteirinha.
     * @return array{id:int,cpf:?string,existed:bool,alreadyExcluded:bool,affected:int}
     *
     * @throws \DomainException Se a carteirinha ou o status "Impresso" não forem encontrados.
     */
    public function print(PrintDTO $dto): array
    {
        $carteirinhaId = $this->carteirinhas->idByCpf($dto->cpfDigits);
        if (! $carteirinhaId) {
            throw new \DomainException('Carteirinha não encontrada para o CPF informado.', 404);
        }

        $statusImpressoId = $this->statusRepo->idByTipo(CardStatus::PRINTED->value);
        if (! $statusImpressoId) {
            throw new \DomainException('Status "Impresso" não encontrado.', 422);
        }

        // A operação é idempotente para evitar histórico duplicado em reenvios.
        $lastStatusId = $this->statusRepo->latestStatusIdByCarteirinhaId($carteirinhaId);
        if ((int) $lastStatusId === (int) $statusImpressoId) {
            return [
                'updated' => false,
                'carteirinha_id' => $carteirinhaId,
                'previous_status_id' => $lastStatusId,
                'current_status_id' => $statusImpressoId,
            ];
        }

        DB::transaction(function () use ($carteirinhaId, $statusImpressoId, $dto) {
            $this->statusUsuario->createStatusUsuario(
                carteirinhaId: $carteirinhaId,
                statusId: $statusImpressoId,
                usuarioLogado: $dto->userUuid,
            );
        });

        return [
            'updated' => true,
            'carteirinha_id' => $carteirinhaId,
            'previous_status_id' => $lastStatusId,
            'current_status_id' => $statusImpressoId,
        ];
    }

    /**
     * Executa a atualização de uma carteirinha.
     *
     * @param  UpdateDTO  $dto  DTO com os dados de atualização.
     * @return array<string,mixed> Payload para o `UpdateResource`.
     */
    public function update(UpdateDTO $dto): array
    {
        $dtNascimento = $dto->nascimento
            ? Carbon::createFromFormat('d/m/Y', $dto->nascimento)->format('d/m/Y')
            : null;

        $validadeSql = $dto->validade
            ? Carbon::createFromFormat('d/m/Y', $dto->validade)->toDateString() // Formato Y-m-d
            : null;

        $payload = [
            'nome_razao' => $dto->nome,
            'cpf_cnpj' => Cpf::mask($dto->cpfDigits),
            'dt_nascimento' => $dtNascimento,           // Formato d/m/Y
            'sexo' => $dto->sexo,
            'municipio_id' => $dto->municipio,
            'estado_id' => $dto->uf,
            'partido_id' => $dto->partidoId,
            'celular' => ['valor' => $dto->telefone, 'autorizar_contato' => true],
            'email' => ['valor' => $dto->email,    'autorizar_contato' => true],
            'naturezas' => [[
                'pivot' => [
                    'uuid' => $dto->cargoUuid,
                    'natureza_id' => $dto->cargo,
                    'municipio_id' => $dto->municipio,
                    'estado_id' => $dto->uf,
                    'dt_inicio' => null,
                    'dt_fim' => null,
                    'justificativa_id' => $dto->justificativa ?? 3, // Usa 3 como padrão se nulo.
                ],
            ]],
        ];

        $this->api->updatePerson($dto->uuid, $payload, $dto->token);
        $externalUpdated = true;

        $pessoa = $this->api->getPersonByUuid($dto->uuid, $dto->token);
        $carteiraAtivada = false;
        if (! data_get($pessoa, 'carteira')) {
            $this->api->activateCarteira($dto->uuid, $dto->token);
            $carteiraAtivada = true;
        }

        $statusUpdated = false;
        $fotoSaved = false;
        $termoSaved = false;
        $validadeUpdated = false;

        $carteirinhaId = DB::transaction(function () use ($dto, $validadeSql, &$statusUpdated, &$fotoSaved, &$termoSaved, &$validadeUpdated) {
            // 5.1) Realiza o "upsert" da carteirinha local.
            $carteirinhaId = $this->carteirinhas->upsertCarteirinha(
                where: ['cpf' => $dto->cpfDigits],
                values: [
                    'id_usuario_logado' => $dto->userUuid,
                    'uf_id' => $dto->uf,
                    'municipio_id' => $dto->municipio,
                    'cargo_id' => $dto->cargo,
                ]
            );

            // 5.2) Garante que o status seja "Concluído", se necessário.
            $statusConcluidoId = $this->statusRepo->idByTipo(CardStatus::COMPLETED->value);
            $lastStatusId = $this->statusRepo->latestStatusIdByCarteirinhaId($carteirinhaId);

            if ((int) $lastStatusId !== (int) $statusConcluidoId) {
                $this->statusUsuario->createStatusUsuario(
                    carteirinhaId: $carteirinhaId,
                    statusId: $statusConcluidoId,
                    usuarioLogado: $dto->userUuid
                );
                $statusUpdated = true;
            }

            // 5.3) Salva a foto (base64), se fornecida.
            if ($dto->fotoBase64) {
                $fotoSaved = $this->carteirinhas->saveFotoBase64($carteirinhaId, $dto->fotoBase64, $dto->userUuid);
            }

            // 5.4) Salva o termo (base64), se fornecido.
            if ($dto->termoBase64) {
                $termoSaved = $this->carteirinhas->saveTermoBase64($carteirinhaId, $dto->termoBase64, $dto->userUuid);
            }

            // 5.5) Atualiza a data de validade.
            if ($validadeSql) {
                $this->carteirinhas->updateValidadeByCpf($dto->cpfDigits, $validadeSql);
                $validadeUpdated = true;
            }

            return $carteirinhaId;
        });

        return [
            'uuid' => $dto->uuid,
            'carteirinha_id' => $carteirinhaId,
            'external_updated' => $externalUpdated,
            'status_updated' => $statusUpdated,
            'carteira_ativada' => $carteiraAtivada,
            'foto_saved' => $fotoSaved,
            'termo_saved' => $termoSaved,
            'validade_updated' => $validadeUpdated,
        ];
    }

    /**
     * Monta os detalhes da carteirinha por UUID, combinando dados da API externa e locais.
     *
     * @param  GetByUuidDTO  $dto  DTO com o UUID para a busca.
     * @return array<string,mixed> Payload para o `ShowResource`.
     */
    public function getByUuid(GetByUuidDTO $dto): array
    {
        $p = $this->api->getPersonByUuid($dto->uuid, $dto->token);

        $cpfMasked = (string) data_get($p, 'cpf_cnpj');
        $cpfDigits = Cpf::unmask($cpfMasked) ?? '';

        $carteirinhaId = $this->carteirinhas->idByCpf($cpfDigits);
        $fotoPath = $this->carteirinhas->photoPathByCarteirinhaId($carteirinhaId);
        $photoUrl = $fotoPath
            ? asset('storage/'.$fotoPath)
            : asset('storage/files/foto/default.png');

        // A consulta por UUID também garante o espelho local necessário à impressão.
        $defaultValidadeYmdHis = Carbon::createFromFormat('d/m/Y', '31/12/2027')
            ->endOfDay()->format('Y-m-d H:i:s');

        $dates = $this->carteirinhas->getOrCreateWithDefaultValidade($cpfDigits, $defaultValidadeYmdHis);
        $validadeYmd = $dates ? Carbon::parse($dates->validade)->format('Y-m-d') : null;
        $emissaoYmd = $dates ? Carbon::parse($dates->created_at)->format('Y-m-d') : null;

        $statusImpressoId = $this->statusRepo->idByTipo(CardStatus::PRINTED->value);
        if ($statusImpressoId && $carteirinhaId) {
            $lastStatusId = $this->statusRepo->latestStatusIdByCarteirinhaId((int) $carteirinhaId);
            if ((int) $lastStatusId !== (int) $statusImpressoId) {
                $this->statusUsuario->createStatusUsuario(
                    carteirinhaId: (int) $carteirinhaId,
                    statusId: (int) $statusImpressoId,
                    usuarioLogado: $dto->userUuid ?? 'system' // Auditoria do sistema
                );
            }
        }

        return [
            'uuid' => data_get($p, 'uuid'),
            'name' => data_get($p, 'nome_razao'),
            'cpf' => $cpfMasked,
            'nascimento' => ($d = data_get($p, 'dt_nascimento')) ? Carbon::parse($d)->format('Y-m-d') : null,
            'cargo' => data_get($p, 'naturezas.0.descricao'),
            'partido' => data_get($p, 'partido.sigla'),
            'sex' => data_get($p, 'sexo'),
            'uf' => data_get($p, 'municipio.sigla_uf'),
            'municipio' => data_get($p, 'municipio.descricao'),
            'photo_url' => $photoUrl,
            'validade' => $validadeYmd,
            'emissao' => $emissaoYmd,
        ];
    }

    /**
     * Executa o soft delete de uma carteirinha por ID.
     *
     * @param  DestroyDTO  $dto  DTO com o ID da carteirinha a ser excluida.
     * @return array{id:int,cpf:?string,existed:bool,alreadyExcluded:bool,affected:int}
     */
    public function destroy(DestroyDTO $dto): array
    {
        $row = $this->carteirinhas->findByIdBasic($dto->id);
        if (! $row) {
            return [
                'id' => $dto->id,
                'cpf' => null,
                'existed' => false,
                'alreadyExcluded' => false,
                'affected' => 0,
            ];
        }

        if ((bool) $row->excluido === true) {
            return [
                'id' => $row->id,
                'cpf' => $row->cpf ?? null,
                'existed' => true,
                'alreadyExcluded' => true,
                'affected' => 0,
            ];
        }

        $affected = $this->carteirinhas->markExcludedById($dto->id);

        return [
            'id' => $row->id,
            'cpf' => $row->cpf ?? null,
            'existed' => true,
            'alreadyExcluded' => false,
            'affected' => (int) $affected,
        ];
    }
}
