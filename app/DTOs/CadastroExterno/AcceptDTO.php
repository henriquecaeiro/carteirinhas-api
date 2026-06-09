<?php

namespace App\DTOs\CadastroExterno;

use App\Http\Requests\CadastroExterno\AcceptRequest;
use App\Support\Cpf;

/**
 * Data Transfer Object (DTO) para o aceite de um cadastro externo.
 *
 * Este DTO encapsula os dados necessários para processar o aceite de um cadastro,
 * garantindo que as informações estejam tipadas e normalizadas antes de serem
 * passadas para a camada de serviço. Inclui dados de autenticação, pessoais,
 * de localização, cargo e caminhos para arquivos já armazenados.
 *
 * @property-read string $token Token de autenticação.
 * @property-read string $cpfDigits CPF do usuário (somente dígitos).
 * @property-read string $nome Nome completo do usuário.
 * @property-read string $genero Gênero do usuário.
 * @property-read string $nascimentoDmy Data de nascimento no formato d/m/Y.
 * @property-read string $email Endereço de e-mail do usuário.
 * @property-read ?string $telefone Número de telefone do usuário.
 * @property-read int $municipioId ID do município.
 * @property-read int $ufId ID da Unidade Federativa (UF).
 * @property-read int $cargo ID do cargo (ex: 3=Prefeito, 4=Vice, 5=Vereador).
 * @property-read ?int $justificativaId ID da justificativa (se aplicável).
 * @property-read ?string $fotoPath Caminho/URL da foto já armazenada.
 * @property-read ?string $anexoPath Caminho/URL do anexo (termo) já armazenado.
 * @property-read ?string $userUuid UUID do usuário logado para auditoria.
 */
final class AcceptDTO
{
    /**
     * Construtor do AcceptDTO.
     *
     * @param  string  $token  Token de autenticação.
     * @param  string  $cpfDigits  CPF do usuário (somente dígitos).
     * @param  string  $nome  Nome completo do usuário.
     * @param  string  $genero  Gênero do usuário.
     * @param  string  $nascimentoDmy  Data de nascimento no formato d/m/Y.
     * @param  string  $email  Endereço de e-mail do usuário.
     * @param  ?string  $telefone  Número de telefone do usuário.
     * @param  int  $municipioId  ID do município.
     * @param  int  $ufId  ID da Unidade Federativa (UF).
     * @param  int  $cargo  ID do cargo.
     * @param  ?int  $justificativaId  ID da justificativa.
     * @param  ?string  $fotoPath  Caminho/URL da foto.
     * @param  ?string  $anexoPath  Caminho/URL do anexo.
     * @param  ?string  $userUuid  UUID do usuário logado para auditoria.
     */
    public function __construct(
        // Autenticação
        public string $token,

        // Identificação
        public string $cpfDigits,      // somente dígitos

        // Dados pessoais
        public string $nome,
        public string $genero,
        public string $nascimentoDmy,  // d/m/Y
        public string $email,
        public ?string $telefone,

        // Vínculos e contexto
        public int $municipioId,
        public int $ufId,
        public int $cargo,             // 3=Prefeito, 4=Vice, 5?; default=Vereador
        public int $partidoId,

        // Campos opcionais
        public ?int $justificativaId,
        public ?string $fotoPath,      // caminho/URL já existente
        public ?string $anexoPath,     // caminho/URL já existente (termo)
        public ?string $userUuid,      // id do usuário logado para auditoria
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado e do bearer token.
     *
     * @param  AcceptRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de AcceptDTO.
     */
    public static function fromRequest(AcceptRequest $r): self
    {
        $v = $r->validated();
        $token = (string) $r->bearerToken();

        return new self(
            token: $token,
            cpfDigits: Cpf::unmask((string) $v['cpf']) ?? '',
            nome: (string) $v['nome'],
            genero: (string) $v['genero'],
            nascimentoDmy: (string) $v['nascimento'],
            email: (string) $v['email'],
            telefone: $r->input('telefone'),

            municipioId: (int) $v['municipio_id'],
            ufId: (int) $v['uf_id'],
            cargo: (int) $v['cargo'],
            partidoId: (int) $v['partido_id'],

            justificativaId: $r->has('justificativa') ? (int) $r->input('justificativa') : null,
            fotoPath: $r->input('foto'),   // já salvo anteriormente
            anexoPath: $r->input('anexo'),  // já salvo anteriormente
            userUuid: $r->input('id_usuario_logado') ?? $r->input('user_uuid'),
        );
    }
}
