<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Oficinas\OficinaResource;
use App\Models\Oficina;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Indicadores extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $oficinas = Oficina::all();
        $bloqueadas = $oficinas->where('bloqueada', true)->count();
        $novas = $oficinas->where('created_at', '>=', now()->subDays(30))->count();
        $paradas = Oficina::query()->paradas()->count();

        return [
            Stat::make('Oficinas', $oficinas->count())
                ->description("{$novas} ".($novas === 1 ? 'nova' : 'novas').' em 30 dias')
                ->url(OficinaResource::getUrl()),
            Stat::make('Bloqueadas', $bloqueadas)
                ->description('Sem acesso ao app')->color($bloqueadas ? 'danger' : 'gray'),
            Stat::make('Paradas', $paradas)
                ->description('Sem OS nem venda há mais de '.Oficina::DIAS_PARADA.' dias')->color($paradas ? 'warning' : 'gray'),
            Stat::make('Usuários ativos', $oficinas->sum('usuarios_ativos'))
                ->description('Em todas as oficinas'),
        ];
    }
}
