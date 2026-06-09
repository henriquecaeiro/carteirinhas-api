<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $cargo
 * @property int $quantidade
 * @property int $uf_id
 * @property int $municipio_id
 * @property string $created_at
 * @property string $updated_at
 */
class QuantidadeCargos extends Model
{
    /**
     * @var array
     */
    protected $fillable = ['cargo', 'quantidade', 'uf_id', 'created_at', 'updated_at'];
}
