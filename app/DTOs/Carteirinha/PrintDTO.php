<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\PrintRequest;
use App\Support\Cpf;

/**
 * Data Transfer Object (DTO) para a requisição de marcação de carteirinha como "impressa".
 *
 * Este DTO encapsula o CPF da carteirinha e o UUID do usuário que realizou a ação,
 * garantindo que os dados estejam tipados e normalizados antes de serem utilizados
 * pela camada de serviço.
 *
 * @property-read string $cpfDigits CPF da carteirinha (somente dígitos).
 * @property-read string $userUuid UUID do usuário que executou a ação.
 */
final class PrintDTO
{
    /**
     * Construtor do PrintDTO.
     *
     * @param  string  $cpfDigits  CPF da carteirinha (somente dígitos).
     * @param  string  $userUuid  UUID do usuário que executou a ação.
     */
    public function __construct(
        public string $cpfDigits,
        public string $userUuid,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * Aceita tanto `user_uuid` quanto `id_usuario_logado` do request para compatibilidade.
     *
     * @param  PrintRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de PrintDTO.
     */
    public static function fromRequest(PrintRequest $r): self
    {
        // aceita tanto user_uuid quanto id_usuario_logado (compat)
        $user = (string) ($r->input('user_uuid') ?: $r->input('id_usuario_logado'));

        return new self(
            cpfDigits: Cpf::unmask((string) $r->input('cpf')) ?? '',
            userUuid: $user
        );
    }
}
