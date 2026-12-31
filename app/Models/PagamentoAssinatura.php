<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pagamentos registrados aqui no painel ou confirmados pelo Asaas. Só o banco grava. */
class PagamentoAssinatura extends Model
{
    protected $table = 'pagamentos_assinatura';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['pago_em' => 'date', 'inicio' => 'date', 'fim' => 'date', 'created_at' => 'datetime'];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Administrador::class);
    }

    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class);
    }
}
