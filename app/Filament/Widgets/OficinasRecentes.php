<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Oficinas\OficinaResource;
use App\Models\Oficina;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class OficinasRecentes extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Últimas oficinas cadastradas')
            ->query(Oficina::query()->latest('created_at')->limit(5))
            ->paginated(false)
            ->recordUrl(fn (Oficina $record) => OficinaResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('nome')->weight('medium'),
                TextColumn::make('usuarios_ativos')->label('Usuários'),
                TextColumn::make('os_total')->label('OS'),
                TextColumn::make('vendas_total')->label('Vendas'),
                TextColumn::make('created_at')->label('Cadastro')->dateTime('d/m/Y H:i'),
            ]);
    }
}
