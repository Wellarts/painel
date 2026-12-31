<?php

namespace App\Filament\Widgets;

use App\Filament\Acoes\Executar;
use App\Models\FalhaAsaas;
use App\Services\PainelBanco;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Só aparece quando há algo que o sistema não conseguiu processar. */
class FalhasAsaas extends TableWidget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return FalhaAsaas::exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Falhas na comunicação com o Asaas')
            ->description('O sistema tenta de novo a cada 5 minutos. Se continuar aqui, confira no site do Asaas.')
            ->query(FalhaAsaas::query()->orderBy('desde'))
            ->paginated([5, 25])
            ->columns([
                TextColumn::make('descricao')->label('O que falhou')->wrap(),
                TextColumn::make('erro')->wrap(),
                TextColumn::make('tentativas'),
                TextColumn::make('desde')->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('resolver')->label('Marcar como resolvida')->requiresConfirmation()
                    ->modalDescription('O sistema para de tentar. Use só depois de conferir no Asaas e acertar a assinatura à mão.')
                    ->action(fn (Action $action, FalhaAsaas $record) => Executar::com(
                        $action, 'Falha resolvida', fn (PainelBanco $b) => $b->resolverFalha($record->id))),
            ]);
    }
}
