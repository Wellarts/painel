<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Totais por dia do site de divulgação, somente leitura. Quem grava é a rota /acesso. */
class AcessoSite extends Model
{
    protected $table = 'acessos_site';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['dia' => 'date'];
    }
}
