<?php

namespace App\Filament\Resources\Cobrancas;

use App\Filament\Resources\Cobrancas\Pages\ListarCobrancas;
use App\Filament\Resources\Oficinas\OficinaResource;
use App\Models\Assinatura;
use App\Models\Cobranca;
use App\Models\Plano;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CobrancaResource extends Resource
{
    protected static ?string $model = Cobranca::class;

    protected static ?string $slug = 'cobrancas';

    protected static ?string $modelLabel = 'cobrança';

    protected static ?string $pluralModelLabel = 'cobranças';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('vencimento', 'desc')
            ->emptyStateHeading('Nenhuma cobrança')
            ->columns([
                TextColumn::make('oficina_nome')->label('Oficina')->searchable()->weight('medium')
                    ->url(fn (Cobranca $record) => OficinaResource::getUrl('view', ['record' => $record->oficina_id])),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn (string $state) => Cobranca::SITUACOES[$state])
                    ->color(fn (string $state) => Cobranca::CORES[$state])
                    ->tooltip(fn (Cobranca $record) => 'Atualizada em '.$record->updated_at->format('d/m/Y H:i')),
                TextColumn::make('valor_centavos')->label('Valor')->sortable()
                    ->formatStateUsing(fn (int $state) => Plano::reais($state)),
                TextColumn::make('vencimento')->date('d/m/Y')->sortable(),
                TextColumn::make('pago_em')->label('Pago em')->date('d/m/Y')->sortable()->placeholder('—'),
                TextColumn::make('forma')->formatStateUsing(fn (string $state) => Cobranca::FORMAS[$state] ?? $state),
                TextColumn::make('plano_nome')->label('Plano')
                    ->description(fn (Cobranca $record) => Assinatura::CICLOS[$record->ciclo]),
            ])
            ->filters([SelectFilter::make('situacao')->label('Situação')->multiple()->options(Cobranca::SITUACOES)])
            ->recordActions([
                Action::make('fatura')->label('Abrir fatura')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (Cobranca $record) => $record->link !== null && $record->situacao !== 'cancelada')
                    ->url(fn (Cobranca $record) => $record->link, shouldOpenInNewTab: true),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListarCobrancas::route('/')];
    }
}
