<?php

namespace App\Filament\Acoes;

use App\Models\Usuario;
use App\Services\PainelBanco;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

class AcoesUsuario
{
    /** @return array<Action> */
    public static function todas(): array
    {
        return [self::senha(), self::ativo()];
    }

    private static function senha(): Action
    {
        return Action::make('senha')
            ->label('Nova senha')
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->modalHeading(fn (Usuario $record) => "Nova senha para {$record->nome}")
            ->modalDescription('A senha atual deixa de valer e a pessoa precisa entrar de novo em todos os aparelhos.')
            ->modalSubmitActionLabel('Trocar senha')
            ->schema([
                TextInput::make('senha')->password()->revealable()->required()->minLength(8)->maxLength(72)
                    ->autocomplete('new-password'),
            ])
            ->action(fn (Action $action, Usuario $record, array $data) => Executar::com(
                $action, 'Senha trocada', fn (PainelBanco $b) => $b->definirSenha($record->id, $data['senha'])));
    }

    private static function ativo(): Action
    {
        return Action::make('ativo')
            ->label(fn (Usuario $record) => $record->ativo ? 'Desativar' : 'Ativar')
            ->icon(fn (Usuario $record) => $record->ativo ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
            ->color(fn (Usuario $record) => $record->ativo ? 'danger' : 'success')
            ->requiresConfirmation()
            ->modalHeading(fn (Usuario $record) => ($record->ativo ? 'Desativar ' : 'Ativar ').$record->nome.'?')
            ->action(fn (Action $action, Usuario $record) => Executar::com(
                $action, $record->ativo ? 'Usuário desativado' : 'Usuário ativado',
                fn (PainelBanco $b) => $b->definirUsuarioAtivo($record->id, ! $record->ativo)));
    }
}
