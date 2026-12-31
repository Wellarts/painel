<?php

namespace App\Filament\Acoes;

use App\Models\Assinatura;
use App\Models\Oficina;
use App\Models\Plano;
use App\Services\PainelBanco;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class AcoesAssinatura
{
    public static function registrarPagamento(): Action
    {
        $sugerirValor = fn (Get $get, Set $set) => $set('valor', Plano::preco($get('plano'), $get('ciclo')));

        return Action::make('registrarPagamento')
            ->label('Registrar pagamento')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Oficina $record) => $record->assinatura !== null)
            ->modalHeading(fn (Oficina $record) => "Pagamento de {$record->nome}")
            ->modalDescription(fn (Oficina $record) => $record->assinatura->prazo().'. '.($record->assinatura->situacao === 'suspensa'
                ? 'O período novo começa hoje.'
                : 'O período novo começa quando o atual termina.').' Registre só o que já foi recebido por fora do Asaas. '
                .'Se houver cobrança aberta lá, ela é cancelada. Mudando o plano ou o período, a renovação automática também para.')
            ->modalSubmitActionLabel('Registrar')
            ->fillForm(function (Oficina $record): array {
                $a = $record->assinatura;

                return ['plano' => $a->plano_id, 'ciclo' => $a->ciclo, 'pago_em' => today()->toDateString(),
                    'valor' => Plano::preco($a->plano_id, $a->ciclo)];
            })
            ->schema([
                Select::make('plano')->options(fn () => Plano::opcoes())->required()->selectablePlaceholder(false)
                    ->live()->afterStateUpdated($sugerirValor),
                ToggleButtons::make('ciclo')->label('Período')->options(Assinatura::CICLOS)->inline()->required()
                    ->live()->afterStateUpdated($sugerirValor),
                TextInput::make('valor')->label('Valor recebido')->prefix('R$')->numeric()->step(0.01)
                    ->minValue(0)->maxValue(99999)->required(),
                DatePicker::make('pago_em')->label('Pago em')->maxDate(fn () => today())->required(),
                Textarea::make('observacao')->label('Observação')->rows(2)->maxLength(300),
            ])
            ->action(fn (Action $action, Oficina $record, array $data) => Executar::com(
                $action, 'Pagamento registrado', fn (PainelBanco $b) => $b->registrarPagamento($record->id, $data)));
    }

    public static function ajustar(): Action
    {
        return Action::make('ajustarAssinatura')
            ->label('Ajustar assinatura')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('gray')
            ->visible(fn (Oficina $record) => $record->assinatura !== null)
            ->modalHeading(fn (Oficina $record) => "Ajustar assinatura de {$record->nome}")
            ->modalDescription('Para corrigir um erro ou dar uma cortesia. Não entra nos pagamentos, só no histórico.')
            ->modalSubmitActionLabel('Salvar')
            ->fillForm(fn (Oficina $record) => ['plano' => $record->assinatura->plano_id,
                'valida_ate' => $record->assinatura->valida_ate->toDateString()])
            ->schema([
                Select::make('plano')->options(fn () => Plano::opcoes())->required()->selectablePlaceholder(false),
                DatePicker::make('valida_ate')->label('Válida até')->required(),
                Textarea::make('motivo')->required()->rows(2)->maxLength(300),
            ])
            ->action(fn (Action $action, Oficina $record, array $data) => Executar::com(
                $action, 'Assinatura ajustada', fn (PainelBanco $b) => $b->ajustarAssinatura(
                    $record->id, $data['plano'], $data['valida_ate'], $data['motivo'])));
    }
}
