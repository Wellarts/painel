<?php

namespace App\Filament\Resources\Oficinas\RelationManagers;

use App\Filament\Resources\Registros\RegistroResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class RegistrosRelationManager extends RelationManager
{
    protected static string $relationship = 'registros';

    protected static ?string $title = 'Histórico';

    public function table(Table $table): Table
    {
        return RegistroResource::table($table);
    }
}
