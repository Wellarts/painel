<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cobrança do Asaas, somente leitura (visão do banco). Quem atualiza são os avisos do Asaas. */
class Cobranca extends Model
{
    public const SITUACOES = ['aguardando' => 'Aguardando', 'paga' => 'Paga', 'vencida' => 'Vencida',
        'recusada' => 'Cartão recusado', 'estornada' => 'Estornada', 'cancelada' => 'Cancelada'];

    public const CORES = ['aguardando' => 'info', 'paga' => 'success', 'vencida' => 'warning',
        'recusada' => 'danger', 'estornada' => 'danger', 'cancelada' => 'gray'];

    public const ABERTAS = ['aguardando', 'vencida', 'recusada'];

    public const FORMAS = ['PIX' => 'Pix', 'BOLETO' => 'Boleto', 'CREDIT_CARD' => 'Cartão de crédito',
        'DEBIT_CARD' => 'Cartão de débito', 'UNDEFINED' => 'A escolher'];

    protected $table = 'v_cobrancas';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['vencimento' => 'date', 'pago_em' => 'date', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
    }
}
