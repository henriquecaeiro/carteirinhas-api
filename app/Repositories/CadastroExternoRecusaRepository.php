<?php

namespace App\Repositories;

use App\Models\CadastroExternoRecusa;

/**
 * Persistência para "cadastro_externo_recusa".
 *
 * Boas práticas:
 * - Isolar updateOrCreate/upsert e campos de auditoria.
 */
final class CadastroExternoRecusaRepository
{
    /**
     * Upsert por id_cadastro.
     *
     * @param  array<string,mixed>  $payload
     */
    public function upsertByCadastroId(int $idCadastro, array $payload): void
    {
        $payload['updated_at'] = now();
        $payload['excluido'] = $payload['excluido'] ?? false;

        CadastroExternoRecusa::updateOrCreate(
            ['id_cadastro' => $idCadastro],
            $payload
        );
    }

    /**
     * Retorna a recusa vinculada a um cadastro externo (ou null).
     *
     * @param  int  $idCadastro  O ID do cadastro externo.
     * @return \App\Models\CadastroExternoRecusa|null A recusa encontrada ou null.
     */
    public function findByCadastroId(int $idCadastro): ?CadastroExternoRecusa
    {
        return CadastroExternoRecusa::where('id_cadastro', $idCadastro)->first();
    }
}
