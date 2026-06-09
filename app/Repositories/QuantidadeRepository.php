<?php

namespace App\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Repositório para consultas agregadas (cargos, status, pendências de cadastro externo).
 *
 * Observação:
 * - Usa funções janela (ROW_NUMBER) para obter o "status mais recente" por carteirinha (MySQL 8+).
 */
final class QuantidadeRepository
{
    /**
     * Retorna contagem por cargo.
     *
     * - Considera o último status por carteirinha (ROW_NUMBER), aplicando filtros opcionais.
     * - Se $statusTipo for informado, filtra pelo tipo; caso contrário considera qualquer status.
     * - Se $start e $end forem informados, considera apenas status dentro do período.
     *
     * @param  string|null  $start  Y-m-d
     * @param  string|null  $end  Y-m-d
     * @return Collection<int, object> cada item { cargo_id:int, total:int }
     */
    public function countsByCargo(?string $start, ?string $end, ?int $ufId, string|array|null $statusTipo): Collection
    {
        // Usa subquery com ROW_NUMBER para pegar o último status por carteirinha.
        $base = DB::table('status_usuario as su');

        if ($start && $end) {
            $base->whereBetween('su.created_at', [$start.' 00:00:00', $end.' 23:59:59']);
        }

        $base = $base->selectRaw('
            su.id_carteirinha,
            su.id_status,
            ROW_NUMBER() OVER (
                PARTITION BY su.id_carteirinha
                ORDER BY su.created_at DESC, su.id DESC
            ) as rn
        ');

        $t = DB::query()->fromSub($base, 't')
            ->join('status as s', 's.id', '=', 't.id_status')
            ->join('carteirinhas as c', 'c.id', '=', 't.id_carteirinha')
            ->where('t.rn', 1)
            ->whereNotNull('c.cargo_id')
            ->where(function ($q) {
                $q->whereNull('c.excluido')->orWhere('c.excluido', false);
            });

        if ($ufId) {
            $t->where('c.uf_id', $ufId);
        }

        if ($statusTipo) {
            $t->whereIn('s.tipo', (array) $statusTipo);
        }

        return $t->select('c.cargo_id', DB::raw('COUNT(*) AS total'))
            ->groupBy('c.cargo_id')
            ->orderBy('c.cargo_id')
            ->get();
    }

    /**
     * Retorna contagem por "status atual" (último status por carteirinha),
     * com filtros opcionais de período e UF e/ou um status específico.
     *
     * Retorna itens no formato { valor:string, total:int } (valor = s.tipo).
     *
     * @param  string|null  $start  Y-m-d
     * @param  string|null  $end  Y-m-d
     * @return Collection<int, object>
     */
    public function countsByLatestStatus(?string $start, ?string $end, ?int $ufId, string|array|null $statusTipo): Collection
    {
        $base = DB::table('status_usuario as su');

        if ($start && $end) {
            $base->whereBetween('su.created_at', [$start.' 00:00:00', $end.' 23:59:59']);
        }

        $base = $base->selectRaw('
            su.id_carteirinha,
            su.id_status,
            ROW_NUMBER() OVER (
                PARTITION BY su.id_carteirinha
                ORDER BY su.created_at DESC, su.id DESC
            ) as rn
        ');

        $q = DB::query()->fromSub($base, 't')
            ->join('status as s', 's.id', '=', 't.id_status')
            ->where('t.rn', 1);

        if ($ufId) {
            $q->join('carteirinhas as c', 'c.id', '=', 't.id_carteirinha')
                ->where('c.uf_id', $ufId);
        }

        if ($statusTipo) {
            $q->whereIn('s.tipo', (array) $statusTipo);
        }

        return $q->select('s.tipo as valor', DB::raw('COUNT(*) as total'))
            ->groupBy('s.tipo')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Total de cadastros externos não excluídos (qualquer status).
     *
     * Filtros opcionais: período (start/end) e UF.
     *
     * @param  string|null  $start  Y-m-d
     * @param  string|null  $end  Y-m-d
     */
    public function countExternal(?string $start = null, ?string $end = null, ?int $ufId = null): int
    {
        $q = DB::table('cadastro_externo')
            ->where(function ($q) {
                $q->whereNull('excluido')->orWhere('excluido', false);
            });

        if ($start && $end) {
            $q->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59']);
        }

        if ($ufId) {
            $q->where('uf_id', $ufId);
        }

        return $q->count();
    }

    /**
     * Total de carteirinhas, considerando o último status por carteirinha,
     * com filtros opcionais de período, UF e tipo de status.
     *
     * @param  string|null  $start  Y-m-d
     * @param  string|null  $end  Y-m-d
     */
    public function countCarteira(?string $start = null, ?string $end = null, ?int $ufId = null, string|array|null $statusTipo = null): int
    {
        $base = DB::table('status_usuario as su');

        if ($start && $end) {
            $base->whereBetween('su.created_at', [$start.' 00:00:00', $end.' 23:59:59']);
        }

        $base = $base->selectRaw('
            su.id_carteirinha,
            su.id_status,
            ROW_NUMBER() OVER (
                PARTITION BY su.id_carteirinha
                ORDER BY su.created_at DESC, su.id DESC
            ) as rn
        ');

        $q = DB::query()->fromSub($base, 't')
            ->join('status as s', 's.id', '=', 't.id_status')
            ->join('carteirinhas as c', 'c.id', '=', 't.id_carteirinha')
            ->where('t.rn', 1)
            ->where(function ($q) {
                $q->whereNull('c.excluido')->orWhere('c.excluido', false);
            });

        if ($ufId) {
            $q->where('c.uf_id', $ufId);
        }

        if ($statusTipo) {
            $q->whereIn('s.tipo', (array) $statusTipo);
        }

        return (int) $q->count();
    }
}
