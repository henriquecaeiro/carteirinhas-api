<?php

namespace App\Http\Resources\CadastroExterno;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Recurso para formatar a listagem de cadastros externos.
 * Este recurso é utilizado para transformar uma coleção de modelos de
 * cadastro externo em um formato de array padronizado para a API,
 * garantindo que apenas os dados necessários sejam expostos.
 *
 * @property \App\Models\CadastroExterno $resource
 */
class IndexResource extends JsonResource
{
    /**
     * Troca o wrapper padrão ("data") por "items" para coleções deste recurso.
     *
     * @var string
     */
    public static $wrap = 'items';

    /**
     * Transforma o modelo em um array serializável.
     * Mapeia os campos do modelo para um formato de API pública,
     * ocultando ou renomeando campos conforme necessário.
     *
     * @param  \Illuminate\Http\Request  $request  A requisição HTTP.
     * @return array<string, mixed> A representação em array do recurso.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'cpf' => $this->cpf,
            'uf_id' => $this->uf_id,
            'municipio_id' => $this->municipio_id,
            'cargo' => $this->cargo,
            'partido_id' => $this->partido_id,
            'genero' => $this->genero,
            'nascimento' => $this->nascimento,
            'status' => $this->status,
            'excluido' => (bool) $this->excluido,
            'foto' => $this->foto,
            'anexo' => $this->anexo,
            'created_at' => optional($this->created_at)->format('d/m/y'),
            'updated_at' => optional($this->updated_at)->format('d/m/y'),
        ];
    }
}
