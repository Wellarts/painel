<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use SensitiveParameter;

/** Quem entra no painel. Não tem relação com os usuários das oficinas. */
class Administrador extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasName
{
    protected $table = 'administradores';

    protected $fillable = ['nome', 'email', 'password', 'ativo'];

    protected $hidden = ['password', 'remember_token', 'segredo_2fa', 'codigos_2fa'];

    protected $attributes = ['ativo' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'ativo' => 'boolean',
            'segredo_2fa' => 'encrypted',
            'codigos_2fa' => 'encrypted:array',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $valor) => mb_strtolower(trim($valor)));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->ativo;
    }

    public function getFilamentName(): string
    {
        return $this->nome;
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->segredo_2fa;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->segredo_2fa = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->codigos_2fa;
    }

    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->codigos_2fa = $codes;
        $this->save();
    }
}
