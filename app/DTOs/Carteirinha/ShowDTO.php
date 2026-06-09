<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\ShowRequest;
use App\Support\Cpf;

/**
 * DTO para exibicao de carteirinha via ID ou CPF.
 */
final class ShowDTO
{
    public function __construct(
        public string $token,
        public ?int $carteirinhaId,
        public ?string $cpfDigits,
        public ?string $userUuid,
    ) {}

    public static function fromRequest(ShowRequest $r): self
    {
        return new self(
            token: (string) $r->bearerToken(),
            carteirinhaId: $r->filled('id') ? (int) $r->input('id') : null,
            cpfDigits: $r->filled('cpf') ? Cpf::unmask((string) $r->input('cpf')) : null,
            userUuid: $r->input('user_uuid')
        );
    }
}
