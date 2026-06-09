<?php

namespace App\Services;

use App\DTOs\CadastroExterno\AcceptDTO;
use App\DTOs\CadastroExterno\DestroyDTO;
use App\DTOs\CadastroExterno\IndexDTO;
use App\DTOs\CadastroExterno\ShowByIdDTO;
use App\DTOs\CadastroExterno\ShowDTO;
use App\DTOs\CadastroExterno\StoreDTO;
use App\DTOs\CadastroExterno\UpdateDTO;
use App\Enums\CardStatus;
use App\Mail\CadastroExternoMail;
use App\Repositories\AnexosRepository;
use App\Repositories\ApiRepository;
use App\Repositories\CadastroExterno\RecusaRepository;
use App\Repositories\CadastroExternoRepository;
use App\Repositories\CarteirinhasRepository;
use App\Repositories\StatusRepository;
use App\Repositories\StatusUsuarioRepository;
use App\Support\Cpf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Orquestra as operações de negócio para cadastros externos.
 * Esta classe centraliza a lógica para criar, atualizar, listar, visualizar e gerenciar
 * o ciclo de vida dos cadastros realizados por usuários externos, coordenando
 * repositórios, serviços de e-mail e APIs externas.
 */
final class CadastroExternoService
{
    public function __construct(
        private CadastroExternoRepository $repo,
        private ApiRepository $api,
        private RecusaRepository $recusas,
        private CarteirinhasRepository $carteirinhas,
        private StatusRepository $statusRepo,
        private StatusUsuarioRepository $statusUsuarioRepo,
        private AnexosRepository $anexosRepo,
    ) {}

    /**
     * Executa o caso de uso de listagem paginada de cadastros externos, aplicando filtros.
     *
     * @param  IndexDTO  $dto  DTO contendo os parâmetros de filtro e paginação.
     * @return LengthAwarePaginator Um paginador com os resultados.
     */
    public function index(IndexDTO $dto): LengthAwarePaginator
    {
        return $this->repo->paginateList(
            status: $dto->status,
            onlyNotExcluded: $dto->onlyNotExcluded,
            perPage: $dto->perPage,
            page: $dto->page,
        );
    }

    /**
     * Executa o caso de uso para criar um novo cadastro externo.
     * - Resolve nomes de UF/município via API externa.
     * - Realiza o upload de foto e anexo.
     * - Persiste o registro no banco de dados.
     * - Envia um e-mail de confirmação para o usuário.
     *
     * @param  StoreDTO  $dto  DTO com os dados do novo cadastro.
     * @return array<string,mixed> Um array de dados para ser consumido pelo `StoreResource`.
     *
     * @throws \DomainException Se a UF ou o município forem inválidos.
     */
    public function store(StoreDTO $dto): array
    {
        // Os nomes descritivos são obtidos na integração para evitar tabelas locais duplicadas.
        $estado = $this->api->estadoDescricaoById($dto->ufId);
        $municipio = $this->api->municipioDescricaoByUfAndId($dto->ufId, $dto->municipioId);

        if (! $estado || ! $municipio) {
            throw new \DomainException('UF ou Município inválido(s).', 422);
        }

        $cargoLabel = match ((int) $dto->cargo) {
            3 => 'Prefeito(a)',
            4 => 'Vice-Prefeito(a)',
            default => 'Vereador(a)',
        };

        $fotoPath = Storage::disk('public')->putFile('foto', $dto->foto);
        $anexoPath = $dto->anexo ? Storage::disk('public')->putFile('anexo', $dto->anexo) : null;

        $nascimentoYmd = Carbon::createFromFormat('d/m/Y', $dto->nascimentoDmy)->format('Y-m-d');

        $payload = [
            'nome' => $dto->nome,
            'cpf' => $dto->cpfDigits,
            'email' => $dto->email,
            'telefone' => $dto->telefone,
            'genero' => $dto->genero,

            'uf_id' => $dto->ufId,
            'municipio_id' => $dto->municipioId,

            'cargo' => $dto->cargo,
            'partido_id' => $dto->partidoId,
            'nascimento' => $nascimentoYmd,
            'observacao' => $dto->observacao,

            'foto' => $fotoPath,
            'anexo' => $anexoPath,

            // Define valores padrão para o status e o campo de exclusão.
            'status' => CardStatus::EXTERNAL_REQUEST->value,
            'excluido' => false,
        ];

        $model = $this->repo->create($payload);

        // A notificação não deve invalidar uma solicitação já persistida.
        $emailSent = false;
        try {
            (new CadastroExternoMail(
                nome: $dto->nome,
                cargo: $cargoLabel,
                municipio: $municipio,
                uf: $estado
            ))->sendViaBrevo($dto->email, $dto->nome);

            $emailSent = true;
        } catch (Throwable) {
            $emailSent = false;
        }

        return [
            'id' => $model->id,
            'foto' => $fotoPath,
            'anexo' => $anexoPath,
            'email_sent' => $emailSent,

            // Retorna dados extras que podem ser úteis para depuração ou exibição.
            'estado' => $estado,
            'municipio' => $municipio,
            'cargo_label' => $cargoLabel,
        ];
    }

    /**
     * Executa o caso de uso para buscar um cadastro por CPF (não excluído).
     * Se o status for 'Recusado' e `includeRecusas` for verdadeiro, carrega os motivos da recusa.
     *
     * @param  ShowDTO  $dto  DTO com o CPF e a flag para incluir recusas.
     * @return array<string,mixed>|null Um array com os dados do cadastro ou nulo se não encontrado.
     */
    public function show(ShowDTO $dto): ?array
    {
        $cadastro = $this->repo->findByCpfNotExcluded($dto->cpfDigits);
        if (! $cadastro) {
            return null; // O controlador irá retornar uma resposta 404.
        }

        $out = $cadastro->toArray();

        // Motivos de recusa só são carregados quando solicitados.
        if ($dto->includeRecusas && $cadastro->status === CardStatus::REJECTED->value) {
            $recusa = $this->recusas->firstActiveByCadastroId($cadastro->id);

            if ($recusa) {
                // Filtra os atributos do modelo de recusa para obter apenas as flags marcadas como `true`.
                $ignorar = ['id', 'id_usuario_logado', 'id_cadastro', 'excluido', 'created_at', 'updated_at'];
                $flags = collect($recusa->getAttributes())
                    ->except($ignorar)
                    ->filter(fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN))
                    ->keys()
                    ->values()
                    ->all();

                $out['recusas'] = $flags;
            } else {
                $out['recusas'] = [];
            }
        }

        return $out;
    }

    /**
     * Executa o caso de uso para buscar um cadastro por ID (não excluído).
     *
     * @param  ShowByIdDTO  $dto  DTO com o ID do cadastro.
     * @return array<string,mixed>|null Um array com os dados do cadastro ou nulo se não encontrado.
     */
    public function showById(ShowByIdDTO $dto): ?array
    {
        $cadastro = $this->repo->findNotExcludedById($dto->id);
        if (! $cadastro) {
            return null;
        }

        return $cadastro->toArray();
    }

    /**
     * Atualiza parcialmente um cadastro externo a partir do CPF (não excluído).
     *
     * @param  UpdateDTO  $dto  DTO com os dados a serem atualizados.
     * @return array<string,mixed>|null Payload para o `UpdateResource` ou nulo se não encontrado.
     */
    public function update(UpdateDTO $dto): ?array
    {
        $current = $this->repo->findByCpfNotExcluded($dto->cpfDigits);
        if (! $current) {
            return null; // O controlador retornará 404.
        }

        $updates = [];

        if (! is_null($dto->nome)) {
            $updates['nome'] = $dto->nome;
        }
        if (! is_null($dto->email)) {
            $updates['email'] = $dto->email;
        }
        if (! is_null($dto->telefone)) {
            $updates['telefone'] = $dto->telefone;
        }
        if (! is_null($dto->ufId)) {
            $updates['uf_id'] = $dto->ufId;
        }
        if (! is_null($dto->municipioId)) {
            $updates['municipio_id'] = $dto->municipioId;
        }
        if (! is_null($dto->cargo)) {
            $updates['cargo'] = $dto->cargo;
        }
        if (! is_null($dto->partidoId)) {
            $updates['partido_id'] = $dto->partidoId;
        }

        if (! is_null($dto->nascimentoDmy)) {
            $updates['nascimento'] = Carbon::createFromFormat('d/m/Y', $dto->nascimentoDmy)->format('Y-m-d');
        }

        $fotoUpdated = false;
        if ($dto->foto) {
            if (! empty($current->foto) && Storage::disk('public')->exists($current->foto)) {
                Storage::disk('public')->delete($current->foto);
            }
            $updates['foto'] = Storage::disk('public')->putFile('foto', $dto->foto);
            $fotoUpdated = true;
        }

        $anexoUpdated = false;
        if ($dto->anexo) {
            if (! empty($current->anexo) && Storage::disk('public')->exists($current->anexo)) {
                Storage::disk('public')->delete($current->anexo);
            }
            $updates['anexo'] = Storage::disk('public')->putFile('anexo', $dto->anexo);
            $anexoUpdated = true;
        }

        // Uma edição devolve a solicitação ao início do fluxo de análise.
        $updates['status'] = CardStatus::EXTERNAL_REQUEST->value;

        $updated = $this->repo->updateById($current->id, $updates);

        return [
            'id' => $updated->id,
            'foto' => $updated->foto,
            'anexo' => $updated->anexo,
            'foto_updated' => $fotoUpdated,
            'anexo_updated' => $anexoUpdated,
        ];
    }

    /**
     * Realiza o soft delete de um cadastro por ID, marcando `excluido` como verdadeiro.
     *
     * @param  DestroyDTO  $dto  DTO com o ID do cadastro a ser excluído.
     * @return array{id:int,excluido:bool}|null Retorna dados da exclusão ou nulo se não encontrado/alterado.
     */
    public function destroyById(DestroyDTO $dto): ?array
    {
        // Verifica se o registro existe e não está excluído.
        $model = $this->repo->findNotExcludedById($dto->id);
        if (! $model) {
            return null; // O controlador retornará 404.
        }

        // Marca o registro como excluído.
        $affected = $this->repo->markExcludedById($dto->id);
        if ($affected === 0) {
            return null; // Nenhuma linha foi alterada (possível concorrência ou já excluído).
        }

        return ['id' => $dto->id, 'excluido' => true];
    }

    /**
     * Aceita e efetiva um cadastro externo, integrando-o ao sistema principal.
     *
     * @param  AcceptDTO  $dto  DTO com os dados para aceitar o cadastro.
     * @return array<string,mixed> Payload para o `AcceptResource`.
     *
     * @throws \DomainException Se houver falhas de validação ou de integração.
     */
    public function accept(AcceptDTO $dto): array
    {
        if (empty($dto->token)) {
            throw new \DomainException('Token não enviado.', 401);
        }

        $maskedCpf = Cpf::mask($dto->cpfDigits);

        /**
         * 1) Regra de Negócio: Se o cargo for Prefeito e já existir um prefeito para o município
         * com um CPF diferente, exige uma justificativa para a substituição.
         */
        if ($dto->cargo === 3) { // ID para Prefeito(a)
            $municipio = $this->api->getMunicipioWithPrefeito($dto->municipioId, $dto->token);
            $prefCpf = data_get($municipio, 'data.prefeito.cpf');

            $temOutroPrefeito = $prefCpf && $prefCpf !== $maskedCpf;
            if ($temOutroPrefeito && is_null($dto->justificativaId)) {
                throw new \DomainException(
                    'Esse município já possui um prefeito. Envie a justificativa para realizar a mudança.',
                    422
                );
            }
        }

        /**
         * 2) Resolve o UUID do cargo a partir da árvore de naturezas da API externa.
         */
        $tree = $this->api->getNaturezasGovernoMunicipal($dto->token);
        $cargoUuid = $this->resolveCargoUuid($dto->cargo, $tree);
        if (! $cargoUuid) {
            throw new \DomainException('Não foi possível resolver o cargo informado.', 422);
        }

        /**
         * 3) Monta o payload da pessoa para a API externa.
         */
        $payload = [
            'nome_razao' => $dto->nome,
            'cpf_cnpj' => $maskedCpf,
            'dt_nascimento' => $dto->nascimentoDmy,
            'sexo' => $dto->genero,
            'municipio_id' => $dto->municipioId,
            'estado_id' => $dto->ufId,

            'celular' => [[
                'valor' => $dto->telefone,
                'autorizar_contato' => true,
            ]],

            'email' => [[
                'valor' => $dto->email,
                'autorizar_contato' => true,
            ]],

            'tipo_pessoa_id' => 1,

            'naturezas' => [[
                'pivot' => [
                    'uuid' => $cargoUuid,
                    'natureza_id' => $dto->cargo,
                    'municipio_id' => $dto->municipioId,
                    'estado_id' => $dto->ufId,
                    'dt_inicio' => null,
                    'dt_fim' => null,
                    'justificativa_id' => $dto->justificativaId,
                ],
            ]],
        ];

        /**
         * 4) Realiza o "upsert" da Pessoa e ativa a carteira na API externa.
         */
        $found = $this->api->findPersonByCpf($maskedCpf, $dto->token);
        $uuid = data_get($found, '0.uuid');

        if ($uuid) {
            $this->api->updatePessoa($uuid, $payload, $dto->token);
        } else {
            $created = $this->api->createPerson($payload, $dto->token);
            $uuid = data_get($created, 'pessoa.uuid');
            if (! $uuid) {
                // Fallback: tenta reler por CPF em caso de inconsistência da API.
                $retry = $this->api->findPersonByCpf($maskedCpf, $dto->token);
                $uuid = data_get($retry, '0.uuid');
            }
        }

        if (! $uuid) {
            throw new DomainException('Não foi possível determinar o UUID da pessoa na API externa.', 502);
        }

        // Ativa a carteira na API externa.
        $this->api->activateCarteira($uuid, $dto->token);

        /**
         * 5) Atualiza o status do cadastro externo local para "Concluído".
         */
        $this->repo->updateStatusByCpf($dto->cpfDigits, CardStatus::COMPLETED->value);

        /**
         * 6) Realiza o "upsert" da Carteirinha local, define o status como "Concluído" e anexa os arquivos.
         */
        $validadeYmd = Carbon::createFromFormat('d/m/Y', '31/12/2027')->toDateString();

        $carteirinhaId = $this->carteirinhas->upsertCarteirinha(where: ['cpf' => $dto->cpfDigits], values: [
            'id_usuario_logado' => $dto->userUuid,
            'municipio_id' => $dto->municipioId,
            'uf_id' => $dto->ufId,
            'cargo_id' => $dto->cargo,
            'validade' => $validadeYmd,
        ]);

        $statusConcluidoId = $this->statusRepo->idByTipo(CardStatus::COMPLETED->value);
        if ($statusConcluidoId) {
            $this->statusUsuarioRepo->ensureStatus($carteirinhaId, $statusConcluidoId, $dto->userUuid);
        }

        $fotoSaved = false;
        $termoSaved = false;

        if ($dto->fotoPath) {
            $this->anexosRepo->upsertPhoto($carteirinhaId, $dto->fotoPath, $dto->userUuid);
            $fotoSaved = true;
        }

        if ($this->repo->hasAnexoByCpf($dto->cpfDigits) && $dto->anexoPath) {
            $this->anexosRepo->upsertTermo($carteirinhaId, $dto->anexoPath, $dto->userUuid);
            $termoSaved = true;
        }

        /**
         * 7) Envia o e-mail de aceite. A falha no envio não interrompe o fluxo.
         */
        $estado = $this->api->estadoDescricaoById($dto->ufId);
        $municipio = $this->api->municipioDescricaoByUfAndId($dto->ufId, $dto->municipioId);
        $cargoLbl = match ($dto->cargo) {
            3 => 'Prefeito(a)',
            4 => 'Vice-Prefeito(a)',
            default => 'Vereador(a)',
        };

        $emailSent = false;
        try {
            (new \App\Mail\CadastroExternoAceiteMail(
                nome: $dto->nome,
                cargo: $cargoLbl,
                municipio: $municipio,
                uf: $estado
            ))->sendViaBrevo($dto->email, $dto->nome);

            $emailSent = true;
        } catch (\Throwable) {
            $emailSent = false;
        }

        /**
         * 8) Retorna o payload final para o `AcceptResource`.
         */
        return [
            'uuid' => $uuid,
            'cpf' => $maskedCpf,
            'carteirinha_id' => $carteirinhaId,
            'status' => CardStatus::COMPLETED->value,
            'foto_saved' => $fotoSaved,
            'termo_saved' => $termoSaved,
            'email_sent' => $emailSent,
        ];
    }

    /**
     * Resolve o UUID do cargo dentro da árvore de "Governo Municipal" da API externa.
     * A lógica preserva o comportamento original do sistema.
     *
     * @param  int  $cargoId  O ID do cargo a ser resolvido.
     * @param  array  $tree  A árvore de naturezas obtida da API.
     * @return string|null O UUID do cargo ou nulo se não encontrado.
     */
    private function resolveCargoUuid(int $cargoId, array $tree): ?string
    {
        // A seleção do grupo de cargos baseia-se em uma regra de negócio preexistente.
        $grupo = in_array($cargoId, [3, 5], true)
            ? data_get($tree, '0.children.0.children', [])
            : data_get($tree, '0.children.1.children', []);

        $match = collect($grupo)->firstWhere('id', $cargoId);

        return is_array($match) ? ($match['uuid'] ?? null) : null;
    }
}
