<?php

namespace App\Http\Resources\CadastroExternoRecusa;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para exibição de detalhes da recusa.
 *
 * Wrapper: "item".
 * Além de campos básicos, compõe "motivos" a partir das colunas booleanas true,
 * ignorando campos de auditoria e chaves técnicas.
 */
class ShowResource extends JsonResource
{
    /** Wrapper singular no padrão do projeto. */
    public static $wrap = 'item';

    /**
     * @param  mixed  $request
     * @return array{
     *   id_cadastro:int,
     *   observacao:?string,
     *   motivos:array<int,string>,
     *   created_at:?string,
     *   updated_at:?string
     * }
     */
    public function toArray($request): array
    {
        // Suporta Eloquent Model ou array shape:
        $attrs = method_exists($this->resource, 'getAttributes')
            ? $this->resource->getAttributes()
            : (array) $this->resource;

        $ignorar = [
            'id', 'id_cadastro', 'id_usuario_logado',
            'excluido', 'created_at', 'updated_at', 'observacao',
        ];

        $motivos = collect($attrs)
            ->reject(fn ($v, $k) => in_array($k, $ignorar, true))
            ->filter(fn ($v) => filter_var($v, FILTER_VALIDATE_BOOL))
            ->keys()
            ->values()
            ->all();

        return [
            'id_cadastro' => (int) ($attrs['id_cadastro'] ?? 0),
            'observacao' => $attrs['observacao'] ?? null,
            'motivos' => $motivos,
            'created_at' => isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            'updated_at' => isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
        ];
    }
}
