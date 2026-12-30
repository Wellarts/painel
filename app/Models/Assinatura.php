<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Assinatura da oficina, somente leitura (visão do banco). Para gravar, use App\Services\PainelBanco. */
class Assinatura extends Model
{
    public const SITUACOES = ['teste' => 'Em teste', 'em_dia' => 'Em dia', 'atrasada' => 'Vencida', 'suspensa' => 'Suspensa'];

    public const CORES = ['teste' => 'info', 'em_dia' => 'success', 'atrasada' => 'warning', 'suspensa' => 'danger'];

    public const CICLOS = ['mensal' => 'Mensal', 'anual' => 'Anual'];

    protected $table = 'v_assinaturas';

    protected $primaryKey = 'oficina_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['teste' => 'boolean', 'valida_ate' => 'date', 'suspensa_em' => 'date'];
    }

    /** Frase curta com o prazo que importa na situação atual. */
    public function prazo(): string
    {
        $validade = $this->valida_ate->format('d/m/Y');

        return match ($this->situacao) {
            'teste' => "Teste até {$validade}",
            'atrasada' => "Venceu em {$validade}, suspende em ".$this->suspensa_em->format('d/m/Y'),
            'suspensa' => ($this->teste ? 'Teste terminou' : 'Venceu')." em {$validade}",
            default => "Válida até {$validade}",
        };
    }
}
