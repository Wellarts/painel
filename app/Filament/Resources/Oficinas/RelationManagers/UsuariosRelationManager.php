<?php

namespace App\Filament\Resources\Oficinas\RelationManagers;

use App\Filament\Resources\Usuarios\UsuarioResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class UsuariosRelationManager extends RelationManager
{
    protected static string $relationship = 'usuarios';

    protected static ?string $title = 'Usuários';

    public function table(Table $table): Table
    {
        return UsuarioResource::configurar($table, comOficina: false);
    }
}
