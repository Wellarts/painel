<?php

namespace App\Filament\Acoes;

use App\Exceptions\RegraDoBanco;
use App\Services\PainelBanco;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class Executar
{
    /** Grava, avisa que deu certo ou mostra a recusa do banco e mantém a janela aberta. */
    public static function com(Action $acao, string $sucesso, Closure $gravar): void
    {
        try {
            $gravar(app(PainelBanco::class));
        } catch (RegraDoBanco $e) {
            Notification::make()->danger()->title('Não foi possível concluir')->body($e->getMessage())->send();
            $acao->halt();
        }

        Notification::make()->success()->title($sucesso)->send();
    }
}
