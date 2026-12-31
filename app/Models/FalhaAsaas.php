<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Aviso ou cancelamento do Asaas que ainda não deu certo (visão do banco). A rotina tenta de novo sozinha. */
class FalhaAsaas extends Model
{
    protected $table = 'v_falhas_asaas';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['desde' => 'datetime'];
    }
}
