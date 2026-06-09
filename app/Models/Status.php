<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $tipo
 * @property string $created_at
 * @property string $updated_at
 * @property StatusUsuario[] $statusUsuarios
 */
class Status extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'status';

    /**
     * @var array
     */
    protected $fillable = ['tipo', 'created_at', 'updated_at'];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function statusUsuarios()
    {
        return $this->hasMany('App\Models\StatusUsuario', 'id_status');
    }
}
