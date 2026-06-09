<?php

namespace App\Services;

use App\DTOs\CadastroExternoRecusa\ShowDTO;
use App\DTOs\CadastroExternoRecusa\StoreDTO;
use App\Enums\CardStatus;
use App\Mail\CadastroExternoRecusaMail;
use App\Models\CadastroExternoRecusa;
use App\Repositories\CadastroExternoRecusaRepository;
use App\Repositories\CadastroExternoRepository;
use DomainException;
use Throwable;

/**
 * Registra a recusa, atualiza o cadastro e tenta notificar a pessoa.
 */
final class CadastroExternoRecusaService
{
    public function __construct(
        private CadastroExternoRecusaRepository $recusaRepo,
        private CadastroExternoRepository $cadastroRepo,
    ) {}

    /**
     * Registra ou atualiza uma recusa e altera status do cadastro para "Recusado".
     *
     * @return array{id_cadastro:int,status:string,notified:bool}
     *
     * @throws \DomainException Quando o cadastro principal não existe.
     */
    public function storeRecusa(StoreDTO $dto): array
    {
        if (! $this->cadastroRepo->existsById($dto->idCadastro)) {
            throw new DomainException('Cadastro não encontrado.', 404);
        }

        $payload = $this->buildRecusaPayload($dto);
        $this->recusaRepo->upsertByCadastroId($dto->idCadastro, $payload);
        $this->cadastroRepo->setStatus($dto->idCadastro, CardStatus::REJECTED->value);

        $notified = false;

        try {
            (new CadastroExternoRecusaMail(nome: $dto->nomeEmail))
                ->sendViaBrevo($dto->recusaEmail, $dto->nomeEmail);
            $notified = true;
        } catch (Throwable $exception) {
            report($exception);
        }

        return [
            'id_cadastro' => $dto->idCadastro,
            'status' => CardStatus::REJECTED->value,
            'notified' => $notified,
        ];
    }

    /**
     * Monta o payload de recusa a partir do DTO.
     *
     * Regras:
     * - Se "motivos" vier como lista de strings, cada item vira coluna=true.
     * - Se não vier "motivos", tentamos extrair do payload bruto quaisquer chaves booleanas
     *   (ex.: foto_invalida, documento_ilegivel, etc.), ignorando campos conhecidos.
     */
    private function buildRecusaPayload(StoreDTO $dto): array
    {
        $payload = [
            'id_usuario_logado' => $dto->userUuid,
        ];

        if ($dto->observacao !== null && $dto->observacao !== '') {
            $payload['observacao'] = $dto->observacao;
        }

        if (is_array($dto->motivos)) {
            foreach ($dto->motivos as $col) {
                $key = trim((string) $col);
                if ($key !== '' && preg_match('/^[a-z0-9_]+$/', $key)) {
                    $payload[$key] = true;
                }
            }
        }

        $reservados = [
            'id_cadastro', 'nome_email', 'recusa_email',
            'observacao', 'motivos', '_token', '_method',
        ];

        foreach ($dto->raw as $key => $value) {
            if (in_array($key, $reservados, true)) {
                continue;
            }
            if (! preg_match('/^[a-z0-9_]+$/', (string) $key)) {
                continue;
            }

            $bool = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            if ($bool === null) {
                continue;
            }
            $payload[$key] = (bool) $bool;
        }

        return $payload;
    }

    /**
     * Retorna a recusa vinculada a um cadastro (ou null se não existir).
     */
    public function getByCadastroId(ShowDTO $dto): ?CadastroExternoRecusa
    {
        return $this->recusaRepo->findByCadastroId($dto->idCadastro);
    }
}
