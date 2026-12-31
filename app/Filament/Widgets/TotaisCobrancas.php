<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Cobrancas\CobrancaResource;
use App\Models\Cobranca;
use App\Models\Plano;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/** Dinheiro das cobranças do Asaas no mês. O que foi registrado à mão não entra. */
class TotaisCobrancas extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Cobranças do Asaas neste mês';

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $mes = [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()];
        $vencidas = Cobranca::query()->whereIn('situacao', ['vencida', 'recusada']);

        return [
            $this->total('Recebido', Cobranca::query()->where('situacao', 'paga')->whereBetween('pago_em', $mes))
                ->color('success'),
            $this->total('A receber', Cobranca::query()->where('situacao', 'aguardando')->whereBetween('vencimento', $mes)),
            $this->total('Vencido', $vencidas, 'De qualquer mês, ')
                ->color((clone $vencidas)->exists() ? 'warning' : 'gray'),
        ];
    }

    private function total(string $titulo, Builder $consulta, string $antes = ''): Stat
    {
        $quantas = (clone $consulta)->count();

        return Stat::make($titulo, Plano::reais((int) $consulta->sum('valor_centavos')))
            ->description("{$antes}{$quantas} ".($quantas === 1 ? 'cobrança' : 'cobranças'))
            ->url(CobrancaResource::getUrl());
    }
}
