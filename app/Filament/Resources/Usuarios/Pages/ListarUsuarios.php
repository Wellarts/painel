<?php

namespace App\Filament\Resources\Usuarios\Pages;

use App\Filament\Resources\Usuarios\UsuarioResource;
use Filament\Resources\Pages\ListRecords;

class ListarUsuarios extends ListRecords
{
    protected static string $resource = UsuarioResource::class;
}
