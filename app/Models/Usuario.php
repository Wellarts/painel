<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Usuário do app, somente leitura (visão do banco). */
class Usuario extends Model
{
    public const FUNCOES = ['admin' => 'Administrador', 'atendente' => 'Atendente', 'mecanico' => 'Mecânico'];

    protected $table = 'v_usuarios';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'created_at' => 'datetime',
            'desativado_em' => 'datetime',
            'ultimo_acesso' => 'datetime',
        ];
    }
}
