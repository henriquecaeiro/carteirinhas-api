<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\UpdateRequest;
use App\Support\Cpf;

/**
 * Data Transfer Object (DTO) para a atualização de uma carteirinha existente.
 *
 * Este DTO encapsula os dados necessários para atualizar uma carteirinha,
 * incluindo informações de autenticação, identificação (UUID), dados pessoais,
 * de contato, localização, cargo, arquivos (foto e termo em base64) e validade.
 *
 * @property-read string $token Token de autenticação.
 * @property-read string $userUuid UUID do usuário que executa a ação.
 * @property-read string $uuid UUID da carteirinha na API externa.
 * @property-read string $nome Nome completo do usuário.
 * @property-read string $cpfDigits CPF do usuário (somente dígitos).
 * @property-read ?string $nascimento Data de nascimento.
 * @property-read ?string $sexo Sexo do usuário.
 * @property-read ?string $telefone Número de telefone do usuário.
 * @property-read ?string $email Endereço de e-mail do usuário.
 * @property-read int $uf ID da Unidade Federativa (UF).
 * @property-read int $municipio ID do município.
 * @property-read int $cargo ID do cargo.
 * @property-read ?string $cargoUuid UUID do cargo.
 * @property-read ?string $fotoBase64 Foto do usuário em base64.
 * @property-read ?string $termoBase64 Termo de consentimento em base64.
 * @property-read ?string $validade Data de validade da carteirinha.
 * @property-read ?int $justificativa ID da justificativa (se aplicável).
 */
final class UpdateDTO
{
    /**
     * Construtor do UpdateDTO.
     *
     * @param  string  $token  Token de autenticação.
     * @param  string  $userUuid  UUID do usuário que executa a ação.
     * @param  string  $uuid  UUID da carteirinha na API externa.
     * @param  string  $nome  Nome completo do usuário.
     * @param  string  $cpfDigits  CPF do usuário (somente dígitos).
     * @param  ?string  $nascimento  Data de nascimento.
     * @param  ?string  $sexo  Sexo do usuário.
     * @param  ?string  $telefone  Número de telefone do usuário.
     * @param  ?string  $email  Endereço de e-mail do usuário.
     * @param  int  $uf  ID da Unidade Federativa (UF).
     * @param  int  $municipio  ID do município.
     * @param  int  $cargo  ID do cargo.
     * @param  ?string  $cargoUuid  UUID do cargo.
     * @param  ?string  $fotoBase64  Foto do usuário em base64.
     * @param  ?string  $termoBase64  Termo de consentimento em base64.
     * @param  ?string  $validade  Data de validade da carteirinha.
     * @param  ?int  $justificativa  ID da justificativa (se aplicável).
     */
    public function __construct(
        // Infra/Contexto
        public string $token,
        public string $userUuid,
        public string $uuid,

        // Dados pessoais/contato
        public string $nome,
        public string $cpfDigits,
        public ?string $nascimento,
        public ?string $sexo,
        public ?string $telefone,
        public ?string $email,

        // Localidade/cargo
        public int $uf,
        public int $municipio,
        public int $cargo,
        public ?string $cargoUuid,
        public int $partidoId,

        // Documentos (base64 data URL)
        public ?string $fotoBase64,
        public ?string $termoBase64,

        // Outros
        public ?string $validade,
        public ?int $justificativa,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * Realiza a compatibilidade de campos como `cargo_uuid`.
     *
     * @param  UpdateRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de UpdateDTO.
     */
    public static function fromRequest(UpdateRequest $r): self
    {
        $cargoUuid = $r->input('cargo_uuid') ?? $r->input('cargo_uuuid');

        return new self(
            token: (string) $r->bearerToken(),
            userUuid: (string) $r->input('user_uuid'),
            uuid: (string) $r->input('uuid'),

            nome: (string) $r->input('nome'),
            cpfDigits: Cpf::unmask((string) $r->input('cpf')) ?? '',
            nascimento: $r->input('nascimento'),
            sexo: $r->input('sexo'),
            telefone: $r->input('telefone'),
            email: $r->input('email'),

            uf: (int) $r->input('uf'),
            municipio: (int) $r->input('municipio'),
            cargo: (int) $r->input('cargo'),
            cargoUuid: $cargoUuid,

            fotoBase64: $r->input('foto'),
            termoBase64: $r->input('termo'),

            validade: $r->input('validade'),
            justificativa: $r->input('justificativa') ? (int) $r->input('justificativa') : null,
        );
    }
}
