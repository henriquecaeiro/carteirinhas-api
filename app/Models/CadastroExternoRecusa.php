<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $id_cadastro
 * @property string $id_usuario_logado
 * @property bool $nome
 * @property bool $cpf
 * @property bool $email
 * @property bool $cargo
 * @property bool $uf_id
 * @property bool $municipio_id
 * @property bool $foto
 * @property bool $anexo
 * @property bool $excluido
 * @property string $created_at
 * @property string $updated_at
 * @property CadastroExterno $cadastroExterno
 */
class CadastroExternoRecusa extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cadastro_externo_recusa';

    /**
     * @var array
     */
    protected $fillable = [
        'id_cadastro',
        'id_usuario_logado',
        'nome',
        'cpf',
        'email',
        'telefone',
        'cargo',
        'uf_id',
        'municipio_id',
        'foto',
        'anexo',
        'excluido',
        'nascimento',
        'observacao',
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function cadastroExterno()
    {
        return $this->belongsTo('App\Models\CadastroExterno', 'id_cadastro');
    }

    /**
     * Prepara uma data para serialização de array / JSON.
     *
     * @return string
     */
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('d/m/Y');
    }
}
