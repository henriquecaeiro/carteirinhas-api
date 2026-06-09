<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nome
 * @property string $cpf
 * @property string $telefone
 * @property string $telefone_cargo
 * @property string $email
 * @property string $email_cargo
 * @property int $cargo
 * @property string $status
 * @property int $uf_id
 * @property int $municipio_id
 * @property string $foto
 * @property string $anexo
 * @property string $observacao
 * @property bool $excluido
 * @property string $created_at
 * @property string $updated_at
 */
class CadastroExterno extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cadastro_externo';

    /**
     * @var array
     */
    protected $fillable = [
        'nome', 'cpf', 'telefone', 'email', 'cargo',
        'status', 'uf_id', 'municipio_id', 'foto', 'anexo',
        'genero', 'observacao', 'excluido', 'nascimento',
        'partido_id', 'partido',
        'created_at', 'updated_at',
    ];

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
