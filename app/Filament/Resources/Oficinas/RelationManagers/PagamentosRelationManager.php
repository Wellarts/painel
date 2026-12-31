<?php

namespace App\Filament\Resources\Oficinas\RelationManagers;

use App\Models\Assinatura;
use App\Models\PagamentoAssinatura;
use App\Models\Plano;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PagamentosRelationManager extends RelationManager
{
    protected static string $relationship = 'pagamentos';

    protected static ?string $title = 'Pagamentos';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Nenhum pagamento registrado')
            ->columns([
                TextColumn::make('pago_em')->label('Pago em')->date('d/m/Y'),
                TextColumn::make('plano.nome')->label('Plano')
                    ->description(fn (PagamentoAssinatura $record) => Assinatura::CICLOS[$record->ciclo]),
                TextColumn::make('valor_centavos')->label('Valor')->formatStateUsing(fn (int $state) => Plano::reais($state)),
                TextColumn::make('inicio')->label('Período')
                    ->formatStateUsing(fn (PagamentoAssinatura $record) => $record->inicio->format('d/m/Y').' a '.$record->fim->format('d/m/Y')),
                TextColumn::make('administrador.nome')->label('Registrado por')->placeholder('Asaas')
                    ->description(fn (PagamentoAssinatura $record) => $record->created_at->format('d/m/Y H:i')),
                TextColumn::make('observacao')->label('Observação')->placeholder('—')->wrap(),
            ]);
    }
}
