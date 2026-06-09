<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $id_carteirinha
 * @property string $tipo
 * @property string $caminho
 * @property string $created_at
 * @property string $updated_at
 * @property Carteirinhas $carteirinha
 */
class Anexos extends Model
{
    /**
     * @var array
     */
    protected $fillable = [
        'id_carteirinha',
        'tipo',
        'caminho',
        'nome',
        'descricao',
        'excluido',
        'id_usuario_logado',
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function carteirinha()
    {
        return $this->belongsTo(Carteirinhas::class, 'id_carteirinha');
    }
}
