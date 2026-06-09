<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Carteirinhas extends Model
{
    use HasFactory;

    protected $table = 'carteirinhas';

    protected $fillable = [
        'cpf',
        'validade',
        'excluido',
        'created_at',
        'updated_at',
        'id_usuario_logado',
        'municipio_id',
        'uf_id',
        'cargo_id',
    ];

    protected $casts = [
        'excluido' => 'boolean',
        'validade' => 'datetime',
    ];

    public function anexos(): HasMany
    {
        // supondo chave estrangeira 'id_carteirinha' em 'anexos'
        return $this->hasMany(Anexos::class, 'id_carteirinha');
    }

    public function statusUsuarios(): HasMany
    {
        return $this->hasMany(StatusUsuario::class, 'id_carteirinha');
    }

    /** Último status (model StatusUsuario) por updated_at */
    public function latestStatus(): HasOne
    {
        return $this->hasOne(StatusUsuario::class, 'id_carteirinha')
            ->latestOfMany('updated_at');
    }

    /**
     * Retorna um objeto com {status_tipo, updated_at} do último status,
     * já resolvendo o "tipo" diretamente via join.
     * Útil para trechos que precisam só desses dois campos.
     */
    public function latestStatusWithTipo(): ?object
    {
        return DB::table('status_usuario as su')
            ->join('status as s', 's.id', '=', 'su.id_status')
            ->where('su.id_carteirinha', $this->id)
            ->orderByDesc('su.updated_at')
            ->selectRaw('s.id as status_id, s.tipo as status_tipo, su.updated_at')
            ->limit(1)
            ->first();
    }

    /* =========================
     * Scopes (consultas comuns)
     * ========================= */

    /** Só ativas (excluido = false) */
    public function scopeAtivas($query)
    {
        return $query->where('excluido', false);
    }

    /** Filtra por CPF (aceita com ou sem máscara) */
    public function scopeByCpf($query, string $cpf)
    {
        $digits = preg_replace('/\D/', '', $cpf);

        return $query->where('cpf', $digits ?: $cpf);
    }

    /* =========================
     * Accessors/Mutators (CPF)
     * ========================= */

    /** Retorna o CPF já mascarado em $carteirinha->cpf_masked */
    public function getCpfMaskedAttribute(): ?string
    {
        $d = preg_replace('/\D/', '', $this->attributes['cpf'] ?? '');
        if (strlen($d) === 11) {
            return substr($d, 0, 3).'.'.substr($d, 3, 3).'.'.substr($d, 6, 3).'-'.substr($d, 9, 2);
        }

        return $this->attributes['cpf'] ?? null;
    }

    /** Salva sempre o CPF sem máscara */
    public function setCpfAttribute($value): void
    {
        $this->attributes['cpf'] = preg_replace('/\D/', '', (string) $value);
    }
}
