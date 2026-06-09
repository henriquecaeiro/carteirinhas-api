<?php

namespace App\Http\Resources\CadastroExterno;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a exibição de um único cadastro externo.
 * Este recurso define a estrutura de dados para a visualização detalhada
 * de um cadastro, incluindo informações de recusa, se disponíveis.
 *
 * @property array{
 *   id: int,
 *   nome: string,
 *   email: string,
 *   telefone: string,
 *   cpf: string,
 *   uf_id: int,
 *   municipio_id: int,
 *   cargo: string,
 *   nascimento: string,
 *   status: string,
 *   excluido: bool,
 *   foto: string|null,
 *   anexo: string|null,
 *   created_at: string,
 *   updated_at: string,
 *   recusas?: array
 * } $resource
 */
class ShowResource extends JsonResource
{
    /**
     * Define um wrapper singular para o recurso, removendo o wrapper "data" padrão.
     *
     * @var string
     */
    public static $wrap = 'item';

    /**
     * Mapeia os campos do recurso para a API pública.
     * Ajusta a representação do modelo para o contrato externo, incluindo
     * condicionalmente as informações de recusa.
     *
     * @param  mixed  $request  A requisição HTTP.
     * @return array<string,mixed> A representação em array do recurso.
     */
    public function toArray($request): array
    {
        $base = [
            'id' => $this['id'] ?? null,
            'nome' => $this['nome'] ?? null,
            'email' => $this['email'] ?? null,
            'telefone' => $this['telefone'] ?? null,
            'cpf' => $this['cpf'] ?? null,
            'uf_id' => $this['uf_id'] ?? null,
            'municipio_id' => $this['municipio_id'] ?? null,
            'cargo' => $this['cargo'] ?? null,
            'partido' => $this['partido_id'] ?? null,
            'genero' => $this['genero'] ?? null,
            'nascimento' => $this['nascimento'] ?? null,
            'status' => $this['status'] ?? null,
            'excluido' => (bool) ($this['excluido'] ?? false),

            'foto' => $this['foto'] ?? null,
            'anexo' => $this['anexo'] ?? null,

            'created_at' => $this['created_at'] ?? null,
            'updated_at' => $this['updated_at'] ?? null,
        ];

        // Adiciona as recusas ao array de retorno se elas existirem no recurso.
        // Isso permite uma resposta flexível que pode ou não incluir detalhes de recusa.
        if (array_key_exists('recusas', $this->resource)) {
            $base['recusas'] = $this['recusas'];
        }

        return $base;
    }
}
