<?php

namespace App\Filament\Resources\Oficinas\Pages;

use App\Filament\Acoes\AcoesOficina;
use App\Filament\Resources\Oficinas\OficinaResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class VerOficina extends ViewRecord
{
    protected static string $resource = OficinaResource::class;

    protected function getHeaderActions(): array
    {
        // A tela mostra o registro já carregado: relê depois de gravar.
        return array_map(
            fn (Action $acao) => $acao->after(fn () => $this->record->refresh()),
            [AcoesOficina::editar(), AcoesOficina::bloquear(), AcoesOficina::desbloquear()],
        );
    }
}
