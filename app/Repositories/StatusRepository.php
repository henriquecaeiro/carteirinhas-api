<?php

namespace App\Repositories;

use App\Models\Status;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class StatusRepository
{
    public function idByTipo(string $tipo): int
    {
        return (int) DB::table('status')->where('tipo', $tipo)->value('id');
    }

    /**
     * Retorna o último status (tipo e updated_at) de uma carteirinha.
     *
     * @return array{tipo:string,updated_at:string}|null
     */
    public function latestTipoAndDateByCarteirinhaId(?int $carteirinhaId): ?array
    {
        if (! $carteirinhaId) {
            return null;
        }

        $row = DB::table('status_usuario as su')
            ->join('status as s', 's.id', '=', 'su.id_status')
            ->where('su.id_carteirinha', $carteirinhaId)
            ->orderByDesc('su.updated_at')
            ->select(['s.tipo', 'su.updated_at'])
            ->first();

        return $row ? ['tipo' => $row->tipo, 'updated_at' => $row->updated_at] : null;
        // formatação (Y-m-d) é feita no Service
    }

    /**
     * Retorna o último status (id) de uma carteirinha.
     *
     * @param  int|null  $carteirinhaId
     * @return array{id:int}|null
     */
    public function latestStatusIdByCarteirinhaId(int $carteirinhaId): ?int
    {
        $id = DB::table('status_usuario')
            ->where('id_carteirinha', $carteirinhaId)
            ->orderByDesc('updated_at')
            ->value('id_status');

        return $id ? (int) $id : null;
    }

    /**
     * Retorna todos os status.
     *
     * @return Collection<int, \App\Models\Status> Coleção de Status.
     */
    public function all(): Collection
    {
        return Status::query()->orderBy('id')->get();
    }

    /**
     * Busca um status por ID.
     *
     * @param  int  $id  O identificador do status.
     * @return \App\Models\Status|null O status encontrado ou null.
     */
    public function findById(int $id): ?Status
    {
        return Status::find($id);
    }

    /**
     * Cria um novo status.
     *
     * @param  string  $tipo  O tipo (nome) do status.
     * @return \App\Models\Status O status criado.
     */
    public function create(string $tipo): Status
    {
        return Status::create(['tipo' => $tipo]);
    }

    /**
     * Atualiza o campo "tipo" de um status identificado pelo ID.
     *
     * @param  int  $id  O ID do status a ser atualizado.
     * @param  string  $tipo  O novo valor de "tipo".
     * @return \App\Models\Status|null O status atualizado ou null se não encontrado.
     */
    public function updateTipoById(int $id, string $tipo): ?Status
    {
        $status = Status::find($id);
        if (! $status) {
            return null;
        }

        $status->update(['tipo' => $tipo]);

        return $status->fresh();
    }
}
