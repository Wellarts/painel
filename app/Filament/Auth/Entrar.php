<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login;
use SensitiveParameter;

class Entrar extends Login
{
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
        ];
    }
}
