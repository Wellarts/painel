<?php

namespace App\Filament\Resources\Registros;

use App\Filament\Resources\Registros\Pages\ListarRegistros;
use App\Models\Registro;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RegistroResource extends Resource
{
    protected static ?string $model = Registro::class;

    protected static ?string $slug = 'historico';

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'histórico';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Quando')->dateTime('d/m/Y H:i'),
                TextColumn::make('administrador.nome')->label('Quem')->placeholder('Asaas'),
                TextColumn::make('acao')->label('Ação')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => Registro::ACOES[$state] ?? $state),
                TextColumn::make('descricao')->label('O que fez')->searchable()->wrap(),
            ])
            ->filters([SelectFilter::make('acao')->label('Ação')->options(Registro::ACOES)]);
    }

    public static function getPages(): array
    {
        return ['index' => ListarRegistros::route('/')];
    }
}
