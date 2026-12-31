<?php

namespace App\Filament\Widgets;

use App\Models\AcessoSite;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;

/** Visitas e downloads do site nos últimos 30 dias. */
class AcessosDoSite extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Site: últimos 30 dias';

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $dias = collect(range(29, 0))->map(fn (int $n) => today()->subDays($n)->toDateString());
        $acessos = AcessoSite::query()->where('dia', '>=', $dias->first())->get();
        $porDia = fn (string $evento): Collection => $dias->map(fn (string $dia) => (int) $acessos
            ->first(fn (AcessoSite $a) => $a->evento === $evento && $a->dia->toDateString() === $dia)?->total);

        $visitantes = $porDia('visitante');
        $aberturas = $visitantes->sum() + $porDia('abertura')->sum();

        return [
            $this->total('Visitantes', $visitantes, "{$this->numero($aberturas)} aberturas da página"),
            $this->total('Cliques em baixar para Android', $porDia('android')),
            $this->total('Cliques em baixar para Windows', $porDia('windows')),
        ];
    }

    private function total(string $titulo, Collection $porDia, ?string $mais = null): Stat
    {
        return Stat::make($titulo, $this->numero($porDia->sum()))
            ->description("Hoje: {$this->numero($porDia->last())}".($mais ? ". {$mais}" : ''))
            ->chart($porDia->all());
    }

    private function numero(int $valor): string
    {
        return number_format($valor, 0, ',', '.');
    }
}
