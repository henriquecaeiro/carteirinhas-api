<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $id_carteirinha
 * @property int $id_status
 * @property string $id_usuario_logado
 * @property string $created_at
 * @property string $updated_at
 * @property Carteirinhas $carteirinha
 * @property Status $status
 */
class StatusUsuario extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'status_usuario';

    /**
     * @var array
     */
    protected $fillable = ['id_carteirinha', 'id_status', 'id_usuario_logado', 'created_at', 'updated_at'];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function carteirinha()
    {
        return $this->belongsTo(Carteirinhas::class, 'id_carteirinha');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function status()
    {
        return $this->belongsTo('App\Models\Status', 'id_status');
    }
}
