<?php

namespace App\Filament\Acoes;

use App\Models\Oficina;
use App\Services\PainelBanco;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

class AcoesOficina
{
    public static function editar(): Action
    {
        return Action::make('editar')
            ->label('Editar dados')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->modalSubmitActionLabel('Salvar')
            ->fillForm(fn (Oficina $record) => $record->only(['nome', 'documento', 'telefone', 'endereco']))
            ->schema([
                TextInput::make('nome')->required()->maxLength(120),
                TextInput::make('documento')->label('CPF ou CNPJ')->maxLength(20),
                TextInput::make('telefone')->tel()->maxLength(30),
                Textarea::make('endereco')->label('Endereço')->rows(2)->maxLength(300),
            ])
            ->action(fn (Action $action, Oficina $record, array $data) => Executar::com(
                $action, 'Dados salvos', fn (PainelBanco $b) => $b->salvarOficina($record->id, $data)));
    }

    public static function bloquear(): Action
    {
        return Action::make('bloquear')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('danger')
            ->visible(fn (Oficina $record) => ! $record->bloqueada)
            ->requiresConfirmation()
            ->modalHeading(fn (Oficina $record) => "Bloquear {$record->nome}?")
            ->modalDescription('Todos os usuários da oficina perdem o acesso ao app. Nada é apagado, e o que ainda não foi enviado fica guardado no aparelho até o desbloqueio.')
            ->modalSubmitActionLabel('Bloquear')
            ->schema([
                Textarea::make('motivo')->label('Motivo (só aparece aqui no painel)')->required()->rows(2)->maxLength(300),
            ])
            ->action(fn (Action $action, Oficina $record, array $data) => Executar::com(
                $action, 'Oficina bloqueada', fn (PainelBanco $b) => $b->bloquearOficina($record->id, $data['motivo'])));
    }

    public static function desbloquear(): Action
    {
        return Action::make('desbloquear')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('success')
            ->visible(fn (Oficina $record) => $record->bloqueada)
            ->requiresConfirmation()
            ->modalHeading(fn (Oficina $record) => "Desbloquear {$record->nome}?")
            ->modalDescription('Os usuários ativos voltam a entrar e a sincronizar.')
            ->modalSubmitActionLabel('Desbloquear')
            ->action(fn (Action $action, Oficina $record) => Executar::com(
                $action, 'Oficina desbloqueada', fn (PainelBanco $b) => $b->desbloquearOficina($record->id)));
    }
}
