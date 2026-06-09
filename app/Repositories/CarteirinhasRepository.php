<?php

// app/Repositories/CarteirinhasRepository.php

namespace App\Repositories;

use App\Models\CadastroExterno;
use App\Models\Carteirinhas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Repositório para operações de persistência de Carteirinhas.
 *
 * Esta classe é responsável por interagir com o modelo `Carteirinhas` e tabelas
 * relacionadas no banco de dados, fornecendo métodos para buscar, criar, atualizar
 * e gerenciar o status e anexos das carteirinhas.
 */
final class CarteirinhasRepository
{
    /**
     * Busca uma carteirinha ativa pelo CPF.
     *
     * @param  string  $cpf  O CPF da carteirinha a ser buscada.
     * @return ?Carteirinhas A instância da carteirinha encontrada ou null.
     */
    public function findActiveByCpf(string $cpf): ?Carteirinhas
    {
        return Carteirinhas::where('cpf', $cpf)->where('excluido', false)->first();
    }

    /**
     * Retorna CPFs e o total de carteirinhas ordenadas pelo último status, filtrando por parâmetros.
     *
     * @param  array<string,mixed>  $myParams  Parâmetros de filtro (status, data_alteracao).
     * @param  int  $page  Número da página atual.
     * @param  int  $perPage  Quantidade de itens por página.
     * @return array{0:array<int,string>, 1:int} Um array contendo a lista de CPFs e o total de resultados.
     */
    public function cpfsByLastStatusFiltered(array $myParams, int $page, int $perPage): array
    {
        $status = (int) ($myParams['status'] ?? 0);
        $date = $myParams['data_alteracao'] ?? null;

        $latestSub = DB::table('status_usuario as su')
            ->join('carteirinhas as c', 'c.id', '=', 'su.id_carteirinha')
            ->where('c.excluido', false)
            ->select('su.id_carteirinha', DB::raw('MAX(su.updated_at) as last_updated'))
            ->groupBy('su.id_carteirinha');

        $cpfQuery = Carteirinhas::query()
            ->where('carteirinhas.excluido', false)
            ->joinSub($latestSub, 'lus', 'lus.id_carteirinha', '=', 'carteirinhas.id')
            ->join('status_usuario as su', 'su.id_carteirinha', '=', 'carteirinhas.id')
            ->whereColumn('su.updated_at', 'lus.last_updated')
            ->when($status > 0, fn ($q) => $q->join('status as s', 's.id', '=', 'su.id_status'))
            ->select('carteirinhas.cpf', 'lus.last_updated')
            ->when(! empty($date), function ($q) use ($date) {
                $start = Carbon::createFromFormat('d/m/Y', $date)->startOfDay();
                $end = Carbon::createFromFormat('d/m/Y', $date)->endOfDay();
                $q->whereBetween('lus.last_updated', [$start, $end]);
            })
            ->when($status > 0, fn ($q) => $q->where('s.id', $status))
            ->orderByDesc('lus.last_updated')
            ->distinct();

        $total = (clone $cpfQuery)->count('carteirinhas.cpf');
        $offset = ($page - 1) * $perPage;

        $cpfs = $cpfQuery->skip($offset)->take($perPage)->pluck('cpf')->all();

        return [$cpfs, $total];
    }

    /**
     * Pagina carteirinhas ativas ordenadas pela data de atualização descendente.
     *
     * @param  int  $page  Número da página atual.
     * @param  int  $perPage  Quantidade de itens por página.
     * @return array{0:array<int,string>, 1:int, 2:int, 3:int} Um array contendo os CPFs, última página, total e itens por página.
     */
    public function paginateActiveCpfsByUpdatedAt(int $page, int $perPage): array
    {
        $paginator = Carteirinhas::query()
            ->where('excluido', false)
            ->orderByDesc('updated_at')
            ->paginate($perPage, ['id', 'cpf'], 'page', $page);

        return [
            $paginator->pluck('cpf')->filter()->values()->all(),
            $paginator->lastPage(),
            $paginator->total(),
            $paginator->perPage(),
        ];
    }

    /**
     * Insere ou atualiza um registro na tabela `carteirinhas`.
     *
     * @param  array<string,mixed>  $where  Condições para encontrar o registro.
     * @param  array<string,mixed>  $values  Valores a serem inseridos ou atualizados.
     * @return int O ID da carteirinha (existente ou recém-criada).
     */
    public function upsertCarteirinha(array $where, array $values): int
    {
        return Carteirinhas::updateOrCreate($where, $values)->id;
    }

    /**
     * Salva uma foto em formato base64 no disco "public" e registra/atualiza em 'anexos'.
     *
     * @param  int  $carteirinhaId  O ID da carteirinha associada.
     * @param  string  $dataUrl  A string da imagem em base64 (data URL).
     * @param  string  $userUuid  O UUID do usuário logado para auditoria.
     */
    public function saveFotoBase64(int $carteirinhaId, string $dataUrl, string $userUuid): void
    {
        if (! preg_match('/^data:image\/(png|jpe?g|webp);base64,/', $dataUrl, $matches)) {
            return;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $base64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $data = base64_decode($base64, true);
        if ($data === false) {
            return;
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $path = "files/foto/{$filename}";
        Storage::disk('public')->put($path, $data);

        DB::table('anexos')->updateOrInsert(
            ['id_carteirinha' => $carteirinhaId, 'tipo' => 'foto'],
            [
                'caminho' => $path,
                'id_usuario_logado' => $userUuid,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /**
     * Retorna o ID de uma carteirinha a partir do CPF.
     *
     * @param  string  $cpfDigits  O CPF da carteirinha (somente dígitos).
     * @return ?int O ID da carteirinha ou null se não encontrada.
     */
    public function idByCpf(string $cpfDigits): ?int
    {
        return DB::table('carteirinhas')->where('cpf', $cpfDigits)->value('id');
    }

    /**
     * Retorna o caminho da foto de uma carteirinha pelo seu ID.
     *
     * @param  ?int  $id  O ID da carteirinha.
     * @return ?string O caminho da foto no storage ou null se não encontrada.
     */
    public function photoPathByCarteirinhaId(?int $id): ?string
    {
        if (! $id) {
            return null;
        }

        return DB::table('anexos')
            ->where('id_carteirinha', $id)
            ->where('tipo', 'foto')
            ->value('caminho');
    }

    /**
     * Retorna a data de validade de uma carteirinha pelo CPF.
     *
     * @param  string  $cpfDigits  O CPF da carteirinha (somente dígitos).
     * @return ?string A data de validade no formato string ou null se não encontrada.
     */
    public function validadeByCpf(string $cpfDigits): ?string
    {
        $v = DB::table('carteirinhas')->where('cpf', $cpfDigits)->value('validade');

        return $v ? (string) $v : null;
    }

    /**
     * Retorna apenas os CPFs cuja carteirinha NÃO está excluída.
     *
     * @param  array<int,string>  $cpfs  Um array de CPFs para filtrar.
     * @return array<int,string> Um array contendo apenas os CPFs de carteirinhas ativas.
     */
    public function filterActiveCpfs(array $cpfs): array
    {
        if (empty($cpfs)) {
            return [];
        }

        return DB::table('carteirinhas as c')
            ->whereIn('c.cpf', $cpfs)
            ->where('c.excluido', false)
            ->distinct()
            ->pluck('c.cpf')
            ->all();
    }

    /**
     * Retorna um mapa de CPF => ID para carteirinhas ativas.
     *
     * @param  array<int,string>  $cpfs  Lista de CPFs para buscar.
     * @return array<string,int> Mapa onde a chave é o CPF e o valor é o ID da carteirinha.
     */
    public function idsByCpfs(array $cpfs): array
    {
        if (empty($cpfs)) {
            return [];
        }

        return Carteirinhas::query()
            ->whereIn('cpf', $cpfs)
            ->where('excluido', false)
            ->pluck('id', 'cpf')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Salva um termo em formato base64 no disco "public" e registra/atualiza em 'anexos'.
     *
     * @param  int  $carteirinhaId  O ID da carteirinha associada.
     * @param  string  $dataUrl  A string do termo em base64 (data URL).
     * @param  string  $userUuid  O UUID do usuário logado para auditoria.
     * @return bool True se o termo foi salvo com sucesso, false caso contrário.
     */
    public function saveTermoBase64(int $carteirinhaId, string $dataUrl, string $userUuid): bool
    {
        if (! preg_match('#^data:(image/(?:png|jpe?g|webp)|application/pdf);base64,#', $dataUrl, $m)) {
            return false;
        }
        $mime = $m[1];
        $imageExtension = explode('/', $mime, 2)[1] ?? null;
        $ext = $mime === 'application/pdf'
            ? 'pdf'
            : ($imageExtension === 'jpeg' ? 'jpg' : $imageExtension);

        $base64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $data = base64_decode($base64, true);
        if ($data === false) {
            return false;
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $path = "files/termo/{$filename}";
        Storage::disk('public')->put($path, $data);

        DB::table('anexos')->updateOrInsert(
            ['id_carteirinha' => $carteirinhaId, 'tipo' => 'termo'],
            [
                'caminho' => $path,
                'id_usuario_logado' => $userUuid,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return true;
    }

    /**
     * Atualiza a data de validade de uma carteirinha pelo CPF.
     *
     * @param  string  $cpfDigits  O CPF da carteirinha (somente dígitos).
     * @param  string  $validYmd  A nova data de validade no formato Y-m-d.
     */
    public function updateValidadeByCpf(string $cpfDigits, string $validYmd): void
    {
        DB::table('carteirinhas')->where('cpf', $cpfDigits)->update(['validade' => $validYmd]);
    }

    /**
     * Retorna CPFs cuja carteirinha está ativa e cujo ÚLTIMO status corresponde ao tipo especificado.
     *
     * @param  array<int,string>  $cpfs  Um array de CPFs para filtrar.
     * @param  string|array  $statusTipo  O tipo de status a ser filtrado.
     * @return array<int,string> Um array contendo os CPFs que correspondem aos critérios.
     */
    public function filterActiveCpfsByLatestStatus(array $cpfs, string|array $statusTipo): array
    {
        if (empty($cpfs)) {
            return [];
        }

        // subquery: último updated_at por carteirinha
        $latestSub = DB::table('status_usuario as su')
            ->select('su.id_carteirinha', DB::raw('MAX(su.updated_at) as last_updated'))
            ->groupBy('su.id_carteirinha');

        return DB::table('carteirinhas as c')
            ->joinSub($latestSub, 'lus', 'lus.id_carteirinha', '=', 'c.id')
            ->join('status_usuario as su', function ($j) {
                $j->on('su.id_carteirinha', '=', 'c.id')
                    ->on('su.updated_at', '=', 'lus.last_updated');
            })
            ->join('status as s', 's.id', '=', 'su.id_status')
            ->whereIn('c.cpf', $cpfs)
            ->where('c.excluido', false)
            ->whereIn('s.tipo', (array) $statusTipo)
            ->distinct()
            ->pluck('c.cpf')
            ->all();
    }

    /**
     * Retorna o último status (id, tipo e updated_at) de uma carteirinha.
     *
     * @return object|null {status_id:int, status_tipo:string, updated_at:datetime}|null
     */
    public function latestStatusWithTipo(int $carteirinhaId): ?object
    {
        return DB::table('status_usuario as su')
            ->join('status as s', 's.id', '=', 'su.id_status')
            ->where('su.id_carteirinha', $carteirinhaId)
            ->orderByDesc('su.updated_at')
            ->selectRaw('s.id as status_id, s.tipo as status_tipo, su.updated_at')
            ->first();
    }

    /**
     * Busca a carteirinha por CPF; se não existir, cria com validade default.
     *
     * @param  string  $cpfDigits  CPF somente dígitos.
     * @param  string  $defaultValidadeYmdHis  Data e hora de validade padrão no formato Y-m-d H:i:s.
     * @return object|null Um objeto com os dados da carteirinha (id, validade, created_at) ou null.
     */
    public function getOrCreateWithDefaultValidade(string $cpfDigits, string $defaultValidadeYmdHis): ?object
    {
        // tenta buscar
        $row = DB::table('carteirinhas')->where('cpf', $cpfDigits)->first();
        if ($row) {
            return $row;
        }

        // cria com validade default
        $now = now();
        DB::table('carteirinhas')->insert([
            'cpf' => $cpfDigits,
            'validade' => $defaultValidadeYmdHis,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // retorna a linha criada
        return DB::table('carteirinhas')->where('cpf', $cpfDigits)->first();
    }

    /**
     * Busca o CPF de uma carteirinha a partir do ID.
     */
    public function cpfById(int $carteirinhaId): ?string
    {
        return DB::table('carteirinhas')
            ->where('id', $carteirinhaId)
            ->where('excluido', false)
            ->value('cpf');
    }

    /**
     * Busca um registro básico de carteirinha por CPF, retornando apenas os campos essenciais.
     *
     * @param  string  $cpfDigits  CPF somente dígitos.
     * @return object|null Um objeto com os campos id, cpf, excluido, created_at, updated_at ou null.
     */
    public function findByCpfBasic(string $cpfDigits): ?object
    {
        return DB::table('carteirinhas')
            ->select('id', 'cpf', 'excluido', 'created_at', 'updated_at')
            ->where('cpf', $cpfDigits)
            ->first();
    }

    /**
     * Busca um registro básico de carteirinha por ID, retornando apenas os campos essenciais.
     *
     * @param  int  $id  ID da carteirinha.
     * @return object|null Um objeto com os campos id, cpf, excluido, created_at, updated_at ou null.
     */
    public function findByIdBasic(int $id): ?object
    {
        return DB::table('carteirinhas')
            ->select('id', 'cpf', 'excluido', 'created_at', 'updated_at')
            ->where('id', $id)
            ->first();
    }

    /**
     * Marca o registro de carteirinha como excluído (soft delete) pelo CPF.
     *
     * Usa uma condição adicional para evitar atualizar registros já excluídos.
     *
     * @param  string  $cpfDigits  CPF da carteirinha a ser marcada como excluída.
     * @return int O número de linhas afetadas pela operação.
     */
    public function markExcludedByCpf(string $cpfDigits): int
    {
        return DB::table('carteirinhas')
            ->where('cpf', $cpfDigits)
            ->where('excluido', false)
            ->update([
                'excluido' => true,
                'updated_at' => now(),
            ]);
    }

    /**
     * Atualiza um registro de CadastroExterno por ID e retorna o modelo atualizado.
     *
     * @param  int  $id  O ID do registro a ser atualizado.
     * @param  array<string,mixed>  $updates  Os campos e seus novos valores.
     * @return \App\Models\CadastroExterno A instância do modelo CadastroExterno atualizada.
     */
    public function updateById(int $id, array $updates): CadastroExterno
    {
        $model = CadastroExterno::findOrFail($id);
        $model->fill($updates)->save();

        return $model->refresh();
    }

    /**
     * Marca o registro de carteirinha como excluído (soft delete) pelo ID.
     *
     * @param  int  $id  O ID da carteirinha a ser marcada como excluída.
     * @return int O número de linhas afetadas pela operação.
     */
    public function markExcludedById(int $id): int
    {
        return DB::table('carteirinhas')
            ->where('id', $id)
            ->where('excluido', false)
            ->update([
                'excluido' => true,
                'updated_at' => now(),
            ]);
    }
}
