<?php

namespace App\Filament\Resources\Usuarios;

use App\Filament\Acoes\AcoesUsuario;
use App\Filament\Resources\Oficinas\OficinaResource;
use App\Filament\Resources\Usuarios\Pages\ListarUsuarios;
use App\Models\Usuario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsuarioResource extends Resource
{
    protected static ?string $model = Usuario::class;

    protected static ?string $slug = 'usuarios';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $navigationLabel = 'Usuários do app';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return self::configurar($table, comOficina: true);
    }

    public static function configurar(Table $table, bool $comOficina): Table
    {
        return $table
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->label('E-mail')->searchable()->copyable()->placeholder('—'),
                TextColumn::make('oficina_nome')->label('Oficina')->searchable()->sortable()->visible($comOficina)
                    ->url(fn (Usuario $record) => OficinaResource::getUrl('view', ['record' => $record->oficina_id])),
                TextColumn::make('funcao')->label('Função')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => Usuario::FUNCOES[$state] ?? $state),
                TextColumn::make('ativo')->label('Situação')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Ativo' : 'Desativado')
                    ->color(fn (bool $state) => $state ? 'success' : 'danger'),
                TextColumn::make('ultimo_acesso')->label('Último login')->dateTime('d/m/Y H:i')->sortable()->placeholder('Nunca'),
            ])
            ->filters([
                SelectFilter::make('funcao')->label('Função')->options(Usuario::FUNCOES),
                TernaryFilter::make('ativo')->label('Situação')
                    ->placeholder('Todos')->trueLabel('Ativos')->falseLabel('Desativados'),
            ])
            ->recordActions(AcoesUsuario::todas());
    }

    public static function getPages(): array
    {
        return ['index' => ListarUsuarios::route('/')];
    }
}
