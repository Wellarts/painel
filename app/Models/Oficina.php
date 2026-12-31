<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Somente leitura (visão do banco). Para gravar, use App\Services\PainelBanco. */
class Oficina extends Model
{
    /** Dias sem OS nem venda para a oficina contar como parada. */
    public const DIAS_PARADA = 30;

    protected $table = 'v_oficinas';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'bloqueada' => 'boolean',
            'created_at' => 'datetime',
            'bloqueada_em' => 'datetime',
            'ultimo_acesso' => 'datetime',
            'ultimo_movimento' => 'datetime',
        ];
    }

    public function assinatura(): HasOne
    {
        return $this->hasOne(Assinatura::class);
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(PagamentoAssinatura::class);
    }

    public function cobrancas(): HasMany
    {
        return $this->hasMany(Cobranca::class);
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class);
    }

    public function registros(): HasMany
    {
        return $this->hasMany(Registro::class);
    }

    /** Liberada, criada há mais de 30 dias e sem OS nem venda nesse período. */
    public function scopeParadas(Builder $query): void
    {
        $limite = now()->subDays(self::DIAS_PARADA);
        $query->where('bloqueada', false)->where('created_at', '<', $limite)
            ->where(fn (Builder $q) => $q->whereNull('ultimo_movimento')->orWhere('ultimo_movimento', '<', $limite));
    }
}
