<?php

namespace App\Filament\Resources\Oficinas\RelationManagers;

use App\Filament\Resources\Cobrancas\CobrancaResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class CobrancasRelationManager extends RelationManager
{
    protected static string $relationship = 'cobrancas';

    protected static ?string $title = 'Cobranças';

    public function table(Table $table): Table
    {
        $table = CobrancaResource::table($table);
        $table->getColumn('oficina_nome')->hidden();

        return $table;
    }
}
