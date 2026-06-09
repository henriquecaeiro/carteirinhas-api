<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\StoreRequest;
use App\Support\Cpf;
use Carbon\Carbon;

/**
 * Data Transfer Object (DTO) para o armazenamento de uma nova carteirinha.
 *
 * Este DTO encapsula os dados necessários para criar ou atualizar uma carteirinha,
 * incluindo informações de autenticação, pessoais, de contato, localização, cargo,
 * datas de emissão/validade e a foto em formato base64. Realiza a normalização
 * de formatos de data para consistência.
 *
 * @property-read string $token Token de autenticação.
 * @property-read string $userUuid UUID do usuário que executa a ação.
 * @property-read string $nome Nome completo do usuário.
 * @property-read string $cpfDigits CPF do usuário (somente dígitos).
 * @property-read ?string $nascimentoYmd Data de nascimento no formato Y-m-d.
 * @property-read ?string $sexo Sexo do usuário.
 * @property-read ?string $telefone Número de telefone do usuário.
 * @property-read ?string $email Endereço de e-mail do usuário.
 * @property-read int $uf ID da Unidade Federativa (UF).
 * @property-read int $municipio ID do município.
 * @property-read int $cargo ID do cargo.
 * @property-read ?string $cargoUuid UUID do cargo.
 * @property-read ?string $emissaoAt Data e hora de emissão (início do dia) no formato Y-m-d H:i:s.
 * @property-read ?string $validadeAt Data e hora de validade (fim do dia) no formato Y-m-d H:i:s.
 * @property-read ?string $fotoBase64 Foto do usuário em base64.
 * @property-read ?int $justificativa ID da justificativa (se aplicável).
 */
final class StoreDTO
{
    /**
     * Construtor do StoreDTO.
     *
     * @param  string  $token  Token de autenticação.
     * @param  string  $userUuid  UUID do usuário que executa a ação.
     * @param  string  $nome  Nome completo do usuário.
     * @param  string  $cpfDigits  CPF do usuário (somente dígitos).
     * @param  ?string  $nascimentoYmd  Data de nascimento no formato Y-m-d.
     * @param  ?string  $sexo  Sexo do usuário.
     * @param  ?string  $telefone  Número de telefone do usuário.
     * @param  ?string  $email  Endereço de e-mail do usuário.
     * @param  int  $uf  ID da Unidade Federativa (UF).
     * @param  int  $municipio  ID do município.
     * @param  int  $cargo  ID do cargo.
     * @param  ?string  $cargoUuid  UUID do cargo.
     * @param  ?string  $emissaoAt  Data e hora de emissão (início do dia) no formato Y-m-d H:i:s.
     * @param  ?string  $validadeAt  Data e hora de validade (fim do dia) no formato Y-m-d H:i:s.
     * @param  ?string  $fotoBase64  Foto do usuário em base64.
     * @param  ?int  $justificativa  ID da justificativa (se aplicável).
     */
    public function __construct(
        // Infra
        public string $token,
        public string $userUuid,

        // Pessoa/contato
        public string $nome,
        public string $cpfDigits,      // CPF só dígitos
        public ?string $nascimentoYmd, // Y-m-d (aceita d/m/Y ou Y-m-d de entrada)
        public ?string $sexo,
        public ?string $telefone,
        public ?string $email,

        // Localidade/cargo
        public int $uf,
        public int $municipio,
        public int $cargo,
        public ?string $cargoUuid,
        public int $partidoId,

        // Datas (emissão e validade) já como Y-m-d H:i:s
        public ?string $emissaoAt,     // startOfDay
        public ?string $validadeAt,    // endOfDay

        // Arquivos
        public ?string $fotoBase64,

        // Outros
        public ?int $justificativa,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * Realiza a normalização de formatos de data e a compatibilidade de campos
     * como `cargo_uuid`.
     *
     * @param  StoreRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de StoreDTO.
     */
    public static function fromRequest(StoreRequest $r): self
    {
        // compat: algumas integrações mandam "cargo_uuuid"
        $cargoUuid = $r->input('cargo_uuid') ?? $r->input('cargo_uuuid');

        // nascimento: aceitar d/m/Y ou Y-m-d, e normalizar para Y-m-d
        $nascimento = $r->input('nascimento');
        $nascimentoYmd = null;
        if ($nascimento) {
            $nascimentoYmd = self::parseFlexibleDateToYmd($nascimento);
        }

        // emissao/validade (d/m/Y) → Y-m-d H:i:s (início/fim do dia)
        $emissaoAt = self::parseDmyToBoundary($r->input('emissao'), 'start'); // 00:00:00
        $validadeAt = self::parseDmyToBoundary($r->input('validade'), 'end');   // 23:59:59

        return new self(
            token: (string) $r->bearerToken(),
            userUuid: (string) $r->input('user_uuid'),

            nome: (string) $r->input('nome'),
            cpfDigits: Cpf::unmask((string) $r->input('cpf')) ?? '',
            nascimentoYmd: $nascimentoYmd,
            sexo: $r->input('sexo'),
            telefone: $r->input('telefone'),
            email: $r->input('email'),

            uf: (int) $r->input('uf'),
            municipio: (int) $r->input('municipio'),
            cargo: (int) $r->input('cargo'),
            cargoUuid: $cargoUuid,
            partidoId: (int) $r->input('partido_id'),

            emissaoAt: $emissaoAt,
            validadeAt: $validadeAt,

            fotoBase64: $r->input('foto'),
            justificativa: $r->input('justificativa') ? (int) $r->input('justificativa') : null,
        );
    }

    /**
     * Converte uma string de data flexível (d/m/Y ou Y-m-d) para o formato Y-m-d.
     *
     * @param  string  $value  A string de data a ser convertida.
     * @return string A data convertida no formato Y-m-d.
     */
    private static function parseFlexibleDateToYmd(string $value): string
    {
        if (preg_match('#^\d{2}/\d{2}/\d{4}$#', $value)) {
            return Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
        }

        // fallback: tenta parse genérico
        return Carbon::parse(str_replace('/', '-', $value))->format('Y-m-d');
    }

    /**
     * Converte uma string de data no formato d/m/Y para Y-m-d H:i:s, no início ou fim do dia.
     *
     * @param  ?string  $value  A string de data a ser convertida.
     * @param  string  $boundary  O limite do dia a ser usado ('start' para início, 'end' para fim).
     * @return ?string A data e hora convertida no formato Y-m-d H:i:s, ou null se o valor for nulo.
     */
    private static function parseDmyToBoundary(?string $value, string $boundary): ?string
    {
        if (! $value) {
            return null;
        }
        $c = Carbon::createFromFormat('d/m/Y', $value);

        return $boundary === 'start'
            ? $c->startOfDay()->format('Y-m-d H:i:s')
            : $c->endOfDay()->format('Y-m-d H:i:s');
    }
}
