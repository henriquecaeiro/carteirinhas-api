<?php

namespace App\DTOs\CadastroExterno;

use App\Http\Requests\CadastroExterno\ShowRequest;
use App\Support\Cpf;

/**
 * Data Transfer Object (DTO) para a exibição de um cadastro externo por CPF.
 *
 * Este DTO encapsula o CPF do cadastro externo a ser exibido e um flag opcional
 * para incluir informações de recusas, garantindo que os dados estejam tipados
 * e normalizados antes de serem processados pela camada de serviço.
 *
 * @property-read string $cpfDigits CPF do usuário (somente dígitos).
 * @property-read bool $includeRecusas Indica se as recusas devem ser incluídas na resposta.
 */
final class ShowDTO
{
    /**
     * Construtor do ShowDTO.
     *
     * @param  string  $cpfDigits  CPF do usuário (somente dígitos).
     * @param  bool  $includeRecusas  Indica se as recusas devem ser incluídas na resposta.
     */
    public function __construct(
        public string $cpfDigits,
        public bool $includeRecusas = true,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * Aceita "include_recusas" opcional na query (?include_recusas=0|1).
     *
     * @param  ShowRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de ShowDTO.
     */
    public static function fromRequest(ShowRequest $r): self
    {
        return new self(
            cpfDigits: Cpf::unmask((string) $r->validated('cpf')) ?? '',
            includeRecusas: filter_var($r->query('include_recusas', true), FILTER_VALIDATE_BOOLEAN),
        );
    }
}
