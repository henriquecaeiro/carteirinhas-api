<?php

namespace App\Repositories;

use App\Models\CadastroExterno;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Repositório para operações de persistência de Cadastro Externo.
 *
 * Esta classe é responsável por interagir com o modelo `CadastroExterno` no banco de dados,
 * fornecendo métodos para listar, criar, buscar e atualizar registros de cadastros externos.
 */
final class CadastroExternoRepository
{
    /**
     * Pagina a listagem de cadastros externos por status, com opção de filtrar excluídos.
     *
     * @param  string  $status  O status pelo qual filtrar os cadastros.
     * @param  bool  $onlyNotExcluded  Se true, retorna apenas cadastros não excluídos.
     * @param  int  $perPage  Quantidade de itens por página.
     * @param  int  $page  Número da página atual.
     * @return LengthAwarePaginator Uma instância de paginador com os resultados.
     */
    public function paginateList(string $status, bool $onlyNotExcluded, int $perPage, int $page): LengthAwarePaginator
    {
        $q = CadastroExterno::query();

        if ($onlyNotExcluded) {
            $q->where('excluido', false);
        }

        $q->where('status', $status)
            ->orderByDesc('created_at');

        // Paginação manual para controlar page/perPage vindos do DTO
        return $q->paginate(perPage: $perPage, page: $page);
    }

    /**
     * Cria um novo registro de cadastro externo.
     *
     * @param  array<string,mixed>  $data  Os dados para a criação do cadastro.
     * @return \App\Models\CadastroExterno A instância do modelo CadastroExterno criada.
     */
    public function create(array $data): CadastroExterno
    {
        return CadastroExterno::create($data);
    }

    /**
     * Busca um cadastro externo por CPF, desde que não esteja excluído.
     *
     * @param  string  $cpfDigits  O CPF do cadastro a ser buscado (somente dígitos).
     * @return ?CadastroExterno A instância do modelo CadastroExterno encontrada ou null.
     */
    public function findByCpfNotExcluded(string $cpfDigits): ?CadastroExterno
    {
        return CadastroExterno::query()
            ->where('excluido', false)
            ->where('cpf', $cpfDigits)
            ->first();
    }

    /**
     * Busca um cadastro externo por ID, desde que não esteja excluído.
     *
     * @param  int  $id  O ID do cadastro a ser buscado.
     * @return ?CadastroExterno A instância do modelo CadastroExterno encontrada ou null.
     */
    public function findNotExcludedById(int $id): ?CadastroExterno
    {
        return CadastroExterno::query()
            ->where('excluido', false)
            ->find($id);
    }

    /**
     * Verifica se um cadastro externo possui um anexo associado.
     *
     * @param  string  $cpfDigits  O CPF do cadastro a ser verificado (somente dígitos).
     * @return bool True se o cadastro possuir um anexo, false caso contrário.
     */
    public function hasAnexoByCpf(string $cpfDigits): bool
    {
        return CadastroExterno::where('cpf', $cpfDigits)
            ->whereNotNull('anexo')
            ->exists();
    }

    /**
     * Verifica se existe um cadastro externo pelo ID.
     *
     * @param  int  $id  O identificador do cadastro.
     * @return bool true se existir, false caso contrário.
     */
    public function existsById(int $id): bool
    {
        return CadastroExterno::whereKey($id)->exists();
    }

    /**
     * Verifica se existe um cadastro externo pelo CPF.
     *
     * @param  string  $cpfDigits  O CPF (somente dígitos) do cadastro a ser verificado.
     * @return bool true se existir, false caso contrário.
     */
    public function existsByCpf(string $cpfDigits): bool
    {
        return CadastroExterno::where('cpf', $cpfDigits)->exists();
    }

    /**
     * Busca um cadastro externo pelo ID.
     *
     * @param  int  $id  O identificador do cadastro.
     * @return \App\Models\CadastroExterno|null O cadastro encontrado ou null.
     */
    public function findById(int $id): ?CadastroExterno
    {
        return CadastroExterno::find($id);
    }

    /**
     * Busca um cadastro externo pelo CPF.
     *
     * @param  string  $cpfDigits  O CPF do cadastro a ser localizado (somente dígitos).
     * @return \App\Models\CadastroExterno|null O cadastro encontrado ou null.
     */
    public function findByCpf(string $cpfDigits): ?CadastroExterno
    {
        return CadastroExterno::where('cpf', $cpfDigits)->first();
    }

    /**
     * Atualiza o status de um cadastro externo identificado pelo ID.
     *
     * @param  int  $id  O identificador do cadastro a ser atualizado.
     * @param  string  $status  O novo status a ser atribuído.
     * @return int O número de registros atualizados.
     */
    public function updateStatusById(int $id, string $status): int
    {
        return CadastroExterno::whereKey($id)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);
    }

    /**
     * Atualiza o status de um cadastro externo identificado pelo CPF.
     *
     * @param  string  $cpfDigits  O CPF do cadastro a ser atualizado (somente dígitos).
     * @param  string  $status  O novo status a ser atribuído.
     * @return int O número de registros atualizados.
     */
    public function updateStatusByCpf(string $cpfDigits, string $status): int
    {
        return CadastroExterno::where('cpf', $cpfDigits)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);
    }

    /**
     * Define o status de um cadastro externo pelo ID (atalho semântico).
     *
     * @param  int  $id  O identificador do cadastro a ser atualizado.
     * @param  string  $status  O novo status a ser atribuído.
     * @return int O número de registros atualizados.
     */
    public function setStatus(int $id, string $status): int
    {
        return $this->updateStatusById($id, $status);
    }

    /**
     * Atualiza um cadastro externo por ID e retorna o modelo atualizado.
     *
     * @param  int  $id  ID do cadastro a ser atualizado.
     * @param  array<string,mixed>  $updates  Campos/valores a serem aplicados.
     */
    public function updateById(int $id, array $updates): CadastroExterno
    {
        $model = CadastroExterno::findOrFail($id);
        $model->fill($updates)->save();

        return $model->refresh();
    }
}
