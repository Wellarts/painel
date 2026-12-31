<?php

namespace App\Filament\Resources\Cobrancas\Pages;

use App\Filament\Resources\Cobrancas\CobrancaResource;
use App\Filament\Widgets\FalhasAsaas;
use App\Filament\Widgets\TotaisCobrancas;
use Filament\Resources\Pages\ListRecords;

class ListarCobrancas extends ListRecords
{
    protected static string $resource = CobrancaResource::class;

    protected function getHeaderWidgets(): array
    {
        return [FalhasAsaas::class, TotaisCobrancas::class];
    }
}
