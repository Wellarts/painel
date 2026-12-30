<?php

namespace App\Filament\Resources\Administradores;

use App\Filament\Resources\Administradores\Pages\ListarAdministradores;
use App\Models\Administrador;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AdministradorResource extends Resource
{
    protected static ?string $model = Administrador::class;

    protected static ?string $slug = 'administradores';

    protected static ?string $modelLabel = 'administrador';

    protected static ?string $pluralModelLabel = 'administradores';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('nome')->required()->maxLength(120),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(255)
                ->mutateStateForValidationUsing(fn (?string $state) => mb_strtolower(trim((string) $state)))
                ->unique(ignoreRecord: true),
            TextInput::make('password')->label('Senha')->password()->revealable()->minLength(12)
                ->autocomplete('new-password')
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Deixe em branco para manter a atual.' : null),
            Toggle::make('ativo')->label('Pode entrar no painel')->default(true)
                ->disabled(fn (?Administrador $record) => $record?->is(auth()->user()) ?? false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('ativo')->label('Situação')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Ativo' : 'Desativado')
                    ->color(fn (bool $state) => $state ? 'success' : 'danger'),
                TextColumn::make('created_at')->label('Criado em')->date('d/m/Y'),
            ])
            ->recordActions([EditAction::make()->modalWidth('lg')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListarAdministradores::route('/')];
    }
}
