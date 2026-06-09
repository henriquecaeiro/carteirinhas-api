<?php

// app/Repositories/StatusUsuarioRepository.php

namespace App\Repositories;

use App\Models\StatusUsuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Repositório para centralizar a lógica de acesso e manipulação de dados relacionados ao status de usuários.
 * Este repositório lida diretamente com a camada de banco de dados para operações complexas
 * que envolvem a entidade StatusUsuario, garantindo que a lógica de negócio permaneça desacoplada
 * e reutilizável.
 */
final class StatusUsuarioRepository
{
    /**
     * Busca o último status de uma lista de CPFs.
     *
     * @param  array<string>  $cpfs  Lista de CPFs para buscar o último status.
     * @return array<string, array{status_tipo: string, updated_at_fmt: string}>
     *                                                                           Um mapa onde a chave é o CPF e o valor é um array associativo
     *                                                                           contendo o tipo de status e a data de atualização formatada.
     *                                                                           Retorna um array vazio se a lista de CPFs de entrada estiver vazia.
     */
    public function lastStatusMapByCpf(array $cpfs): array
    {
        // Retorna um array vazio se não houver CPFs para processar, evitando consultas desnecessárias.
        if (empty($cpfs)) {
            return [];
        }

        // Subconsulta para encontrar a data de atualização mais recente para cada carteirinha.
        // Isso é crucial para garantir que estamos pegando o status mais atual de cada usuário.
        $latestSub = DB::table('status_usuario as su')
            ->join('carteirinhas as c', 'c.id', '=', 'su.id_carteirinha')
            ->where('c.excluido', false)
            ->select('su.id_carteirinha', DB::raw('MAX(su.updated_at) as last_updated'))
            ->groupBy('su.id_carteirinha');

        // Consulta principal que junta os status de usuário, carteirinhas e a subconsulta para
        // obter o último status de cada CPF fornecido.
        $rows = DB::table('status_usuario as su')
            ->join('carteirinhas as c', 'c.id', '=', 'su.id_carteirinha')
            ->joinSub($latestSub, 'lus', 'lus.id_carteirinha', '=', 'c.id')
            ->join('status as s', 's.id', '=', 'su.id_status')
            ->whereIn('c.cpf', $cpfs)
            ->whereColumn('su.updated_at', 'lus.last_updated')
            ->select('c.cpf', 's.tipo as status_tipo', 'su.updated_at')
            ->get();

        // Mapeia os resultados para o formato de retorno esperado.
        $map = [];
        foreach ($rows as $r) {
            $map[$r->cpf] = [
                'status_tipo' => $r->status_tipo,
                'updated_at_fmt' => Carbon::parse($r->updated_at)->format('d/m/Y'),
            ];
        }

        return $map;
    }

    /**
     * Cria um novo registro de StatusUsuario com o status "Não Preenchido" e retorna dados mínimos.
     *
     * @param  int  $carteirinhaId  O ID da carteirinha associada.
     * @param  int  $statusId  O ID do status a ser atribuído.
     * @param  string|null  $usuarioLogado  O UUID do usuário logado que está realizando a operação.
     * @return object Um objeto contendo a data de atualização e o tipo de status do novo registro.
     *                A forma do objeto é {updated_at: string, status_tipo: string}.
     */
    public function createStatusUsuario(int $carteirinhaId, int $statusId, ?string $usuarioLogado): object
    {
        // Cria o novo registro de status do usuário.
        $su = StatusUsuario::create([
            'id_carteirinha' => $carteirinhaId,
            'id_status' => $statusId,
            'id_usuario_logado' => $usuarioLogado,
        ]);

        // Busca os dados recém-criados para retornar as informações necessárias.
        $row = DB::table('status_usuario as su')
            ->join('status as s', 's.id', '=', 'su.id_status')
            ->where('su.id', $su->id)
            ->select('su.updated_at', 's.tipo as status_tipo')
            ->first();

        return (object) [
            'updated_at' => $row->updated_at ?? now(),
            'status_tipo' => $row->status_tipo ?? '',
            'status_id' => $statusId,
        ];
    }

    /**
     * Garante que o último status da carteirinha seja o especificado.
     * Se o último status já for o mesmo, nenhuma ação é tomada, prevenindo duplicatas.
     *
     * @param  int  $carteirinhaId  O ID da carteirinha a ser verificada/atualizada.
     * @param  int  $statusId  O ID do status desejado.
     * @param  string|null  $userUuid  O UUID do usuário que está realizando a alteração.
     */
    public function ensureStatus(int $carteirinhaId, int $statusId, ?string $userUuid = null): void
    {
        // Busca o último status registrado para a carteirinha.
        $last = StatusUsuario::query()
            ->where('id_carteirinha', $carteirinhaId)
            ->orderByDesc('updated_at')
            ->first();

        // Se o último status for o mesmo que o desejado, não faz nada.
        if ($last && (int) $last->id_status === (int) $statusId) {
            return;
        }

        // Cria um novo registro de status se o status atual for diferente.
        StatusUsuario::create([
            'id_carteirinha' => $carteirinhaId,
            'id_status' => $statusId,
            'id_usuario_logado' => $userUuid,
        ]);
    }
}
