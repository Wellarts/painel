<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

/** Plano da assinatura, somente leitura (visão do banco). */
class Plano extends Model
{
    protected $table = 'v_planos';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /** @return array<string, string> */
    public static function opcoes(): array
    {
        return static::orderBy('ordem')->get()
            ->mapWithKeys(fn (self $p) => [$p->id => "{$p->nome} (até {$p->max_usuarios} usuários)"])->all();
    }

    /** Preço em reais, para preencher o formulário. */
    public static function preco(?string $plano, ?string $ciclo): ?float
    {
        $centavos = static::find($plano)?->{$ciclo === 'anual' ? 'anual_centavos' : 'mensal_centavos'};

        return $centavos === null ? null : $centavos / 100;
    }

    public static function reais(int $centavos): string
    {
        return Number::currency($centavos / 100, 'BRL', 'pt_BR');
    }
}
