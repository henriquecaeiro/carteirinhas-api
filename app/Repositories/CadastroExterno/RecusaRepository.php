<?php

namespace App\Repositories\CadastroExterno;

use App\Models\CadastroExternoRecusa;

/**
 * Repositório para operações de persistência de Recusas de Cadastro Externo.
 *
 * Esta classe é responsável por interagir com o modelo `CadastroExternoRecusa`
 * no banco de dados, fornecendo métodos para buscar registros de recusas.
 */
final class RecusaRepository
{
    /**
     * Retorna a primeira recusa ativa (não excluída) para um cadastro externo específico.
     *
     * @param  int  $cadastroId  O ID do cadastro externo.
     * @return ?CadastroExternoRecusa A instância da recusa encontrada ou null.
     */
    public function firstActiveByCadastroId(int $cadastroId): ?CadastroExternoRecusa
    {
        return CadastroExternoRecusa::query()
            ->where('id_cadastro', $cadastroId)
            ->where('excluido', false)
            ->first();
    }
}
