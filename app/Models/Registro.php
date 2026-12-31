<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** O que os administradores fizeram e o que o Asaas informou. Só o banco grava aqui. */
class Registro extends Model
{
    public const ACOES = [
        'editar_oficina' => 'Edição de oficina',
        'bloquear_oficina' => 'Bloqueio',
        'desbloquear_oficina' => 'Desbloqueio',
        'ativar_usuario' => 'Usuário ativado',
        'desativar_usuario' => 'Usuário desativado',
        'trocar_senha' => 'Nova senha',
        'registrar_pagamento' => 'Pagamento',
        'ajustar_assinatura' => 'Ajuste de assinatura',
        'encerrar_renovacao' => 'Fim da renovação',
        'estorno_asaas' => 'Estorno',
        'resolver_falha' => 'Falha resolvida',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Administrador::class);
    }
}
