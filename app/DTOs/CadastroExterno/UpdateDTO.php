<?php

namespace App\DTOs\CadastroExterno;

use App\Http\Requests\CadastroExterno\UpdateRequest;
use App\Support\Cpf;
use Illuminate\Http\UploadedFile;

/**
 * Data Transfer Object (DTO) para a atualização parcial de um cadastro externo.
 *
 * Este DTO encapsula os dados para a atualização de um cadastro externo, permitindo
 * que apenas os campos fornecidos sejam atualizados. O CPF é utilizado como chave
 * de busca, e os campos opcionais podem ser nulos se não forem fornecidos na requisição.
 *
 * @property-read string $cpfDigits CPF do usuário (somente dígitos), usado como chave de busca.
 * @property-read ?string $nome Nome completo do usuário.
 * @property-read ?string $email Endereço de e-mail do usuário.
 * @property-read ?string $telefone Número de telefone do usuário.
 * @property-read ?int $ufId ID da Unidade Federativa (UF).
 * @property-read ?int $municipioId ID do município.
 * @property-read ?int $cargo ID do cargo.
 * @property-read ?string $nascimentoDmy Data de nascimento no formato d/m/Y.
 * @property-read ?UploadedFile $foto Novo arquivo de foto enviado (substitui o existente).
 * @property-read ?UploadedFile $anexo Novo arquivo de anexo (termo) enviado (substitui o existente).
 */
final class UpdateDTO
{
    /**
     * Construtor do UpdateDTO.
     *
     * @param  string  $cpfDigits  CPF do usuário (somente dígitos), usado como chave de busca.
     * @param  ?string  $nome  Nome completo do usuário.
     * @param  ?string  $email  Endereço de e-mail do usuário.
     * @param  ?string  $telefone  Número de telefone do usuário.
     * @param  ?int  $ufId  ID da Unidade Federativa (UF).
     * @param  ?int  $municipioId  ID do município.
     * @param  ?int  $cargo  ID do cargo.
     * @param  ?string  $nascimentoDmy  Data de nascimento no formato d/m/Y.
     * @param  ?UploadedFile  $foto  Novo arquivo de foto enviado (substitui o existente).
     * @param  ?UploadedFile  $anexo  Novo arquivo de anexo (termo) enviado (substitui o existente).
     */
    public function __construct(
        public string $cpfDigits,        // CPF somente dígitos (chave de busca)

        // Campos parciais (nulos = não atualizar)
        public ?string $nome,
        public ?string $email,
        public ?string $telefone,
        public ?int $ufId,
        public ?int $municipioId,
        public ?int $cargo,
        public ?int $partidoId,
        public ?string $nascimentoDmy,   // d/m/Y

        public ?UploadedFile $foto,
        public ?UploadedFile $anexo,     // novo anexo (substitui)
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * @param  UpdateRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de UpdateDTO.
     */
    public static function fromRequest(UpdateRequest $r): self
    {
        $v = $r->validated();

        return new self(
            cpfDigits: Cpf::unmask((string) $v['cpf']) ?? '',

            nome: array_key_exists('nome', $v) ? (string) $v['nome'] : null,
            email: array_key_exists('email', $v) ? (string) $v['email'] : null,
            telefone: array_key_exists('telefone', $v) ? (string) $v['telefone'] : null,
            ufId: array_key_exists('uf_id', $v) ? (int) $v['uf_id'] : null,
            municipioId: array_key_exists('municipio_id', $v) ? (int) $v['municipio_id'] : null,
            cargo: array_key_exists('cargo', $v) ? (int) $v['cargo'] : null,
            partidoId: array_key_exists('partido_id', $v) ? (int) $v['partido_id'] : null,
            nascimentoDmy: array_key_exists('nascimento', $v) ? (string) $v['nascimento'] : null,

            foto: $r->file('foto'),
            anexo: $r->file('anexo'),
        );
    }
}
