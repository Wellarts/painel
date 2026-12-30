<?php

namespace App\Filament\Resources\Administradores\Pages;

use App\Filament\Resources\Administradores\AdministradorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListarAdministradores extends ListRecords
{
    protected static string $resource = AdministradorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->modalWidth('lg')->createAnother(false)];
    }
}
