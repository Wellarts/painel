<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

class Perfil extends EditProfile
{
    protected function getNameFormComponent(): Component
    {
        return TextInput::make('nome')->required()->maxLength(120)->autofocus();
    }
}
