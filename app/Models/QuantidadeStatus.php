<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $id_status
 * @property int $uf_id
 * @property int $municipio_id
 * @property int $quantidade
 * @property string $created_at
 * @property string $updated_at
 * @property Status $status
 */
class QuantidadeStatus extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'quantidade_status';

    /**
     * @var array
     */
    protected $fillable = ['id_status', 'uf_id', 'quantidade', 'created_at', 'updated_at'];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function status()
    {
        return $this->belongsTo('App\Models\Status', 'id_status');
    }
}
