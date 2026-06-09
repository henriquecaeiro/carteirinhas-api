<?php

namespace App\DTOs\Carteirinha;

use Illuminate\Support\Arr;

/**
 * Data Transfer Object (DTO) para encapsular e separar filtros de carteirinhas.
 *
 * Este DTO é responsável por carregar e categorizar os filtros recebidos de uma
 * query string em dois grupos: aqueles destinados à API externa (contatosParams)
 * e aqueles aplicáveis localmente (myParams), como status e data.
 *
 * @property array<string,mixed> $contatosParams Filtros que serão encaminhados para a API externa.
 * @property array<string,mixed> $myParams Filtros aplicados localmente (status/data).
 */
final class FilterDTO
{
    /**
     * Construtor do FilterDTO.
     *
     * Remove valores vazios dos arrays de parâmetros para evitar poluir as chamadas.
     *
     * @param  array<string,mixed>  $contatosParams  Filtros para a API externa.
     * @param  array<string,mixed>  $myParams  Filtros para aplicação local.
     */
    public function __construct(array $contatosParams = [], array $myParams = [])
    {
        // remove valores vazios para evitar poluir as chamadas
        $this->contatosParams = array_filter($contatosParams, fn ($v) => $v !== null && $v !== '');
        $this->myParams = array_filter($myParams, fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Constrói o DTO a partir de um array de query string.
     *
     * @param  array<string,mixed>  $q  O array da query string (ex: Request->query()).
     * @return self Uma nova instância de FilterDTO.
     */
    public static function fromQuery(array $q): self
    {
        $contatos = Arr::only($q, ['municipio_nome', 'cargo', 'cpf']);
        $meus = Arr::only($q, ['status', 'data_alteracao']);

        return new self($contatos, $meus);
    }

    /**
     * Indica se há filtros destinados à API externa.
     *
     * @return bool Retorna true se houver parâmetros em contatosParams, false caso contrário.
     */
    public function hasContatos(): bool
    {
        return ! empty($this->contatosParams);
    }

    /**
     * Indica se há filtros para aplicação local.
     *
     * @return bool Retorna true se houver parâmetros em myParams, false caso contrário.
     */
    public function hasMy(): bool
    {
        return ! empty($this->myParams);
    }
}
