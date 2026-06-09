<?php

namespace App\DTOs\CadastroExterno;

use App\Http\Requests\CadastroExterno\StoreRequest;
use App\Support\Cpf;
use Illuminate\Http\UploadedFile;

/**
 * Data Transfer Object (DTO) para o armazenamento de um novo cadastro externo.
 *
 * Este DTO encapsula os dados de um novo cadastro, incluindo informações pessoais,
 * de contato, localização, cargo, data de nascimento e os arquivos de foto e anexo,
 * garantindo que as informações estejam tipadas e prontas para processamento.
 *
 * @property-read string $nome Nome completo do usuário.
 * @property-read string $cpfDigits CPF do usuário (somente dígitos).
 * @property-read string $email Endereço de e-mail do usuário.
 * @property-read ?string $telefone Número de telefone do usuário.
 * @property-read int $ufId ID da Unidade Federativa (UF).
 * @property-read int $municipioId ID do município.
 * @property-read int $cargo ID do cargo.
 * @property-read string $genero Gênero informado pelo usuário.
 * @property-read ?string $observacao Observação opcional do usuário.
 * @property-read string $nascimentoDmy Data de nascimento no formato d/m/Y.
 * @property-read UploadedFile $foto Arquivo de foto enviado.
 * @property-read ?UploadedFile $anexo Arquivo de anexo (termo) enviado (opcional).
 */
final class StoreDTO
{
    /**
     * Construtor do StoreDTO.
     *
     * @param  string  $nome  Nome completo do usuário.
     * @param  string  $cpfDigits  CPF apenas com dígitos.
     * @param  string  $email  Endereço de e-mail do usuário.
     * @param  string  $telefone  Número de telefone do usuário.
     * @param  int  $ufId  ID da Unidade Federativa (UF).
     * @param  int  $municipioId  ID do município.
     * @param  int  $cargo  ID do cargo.
     * @param  string  $genero  Gênero informado.
     * @param  string|null  $observacao  Observação opcional.
     * @param  string  $nascimentoDmy  Data de nascimento no formato d/m/Y.
     * @param  UploadedFile  $foto  Arquivo de foto enviado.
     * @param  ?UploadedFile  $anexo  Arquivo de anexo (termo) enviado (opcional).
     */
    public function __construct(
        public string $nome,
        public string $cpfDigits,
        public string $email,
        public string $telefone,

        public int $ufId,
        public int $municipioId,

        public int $cargo,
        public int $partidoId,
        public string $genero,
        public ?string $observacao,
        public string $nascimentoDmy,

        public UploadedFile $foto,
        public ?UploadedFile $anexo,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * @param  StoreRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de StoreDTO.
     */
    public static function fromRequest(StoreRequest $r): self
    {
        return new self(
            nome: (string) $r->input('nome'),
            cpfDigits: Cpf::unmask((string) $r->input('cpf')) ?? '',
            email: (string) $r->input('email'),
            telefone: (string) $r->input('telefone'),

            ufId: (int) $r->input('uf_id'),
            municipioId: (int) $r->input('municipio_id'),

            cargo: (int) $r->input('cargo'),
            partidoId: (int) $r->input('partido_id'),
            genero: (string) $r->input('genero'),
            observacao: $r->input('observacao'),
            nascimentoDmy: (string) $r->input('nascimento'),

            foto: $r->file('foto'),
            anexo: $r->file('anexo'),
        );
    }
}
