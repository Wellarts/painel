<?php

namespace App\Filament\Resources\Oficinas;

use App\Filament\Acoes\AcoesAssinatura;
use App\Filament\Acoes\AcoesOficina;
use App\Filament\Resources\Oficinas\Pages\ListarOficinas;
use App\Filament\Resources\Oficinas\Pages\VerOficina;
use App\Filament\Resources\Oficinas\RelationManagers\CobrancasRelationManager;
use App\Filament\Resources\Oficinas\RelationManagers\PagamentosRelationManager;
use App\Filament\Resources\Oficinas\RelationManagers\RegistrosRelationManager;
use App\Filament\Resources\Oficinas\RelationManagers\UsuariosRelationManager;
use App\Models\Assinatura;
use App\Models\Oficina;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OficinaResource extends Resource
{
    protected static ?string $model = Oficina::class;

    protected static ?string $slug = 'oficinas';

    protected static ?string $modelLabel = 'oficina';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('assinatura');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('nome')->searchable()->sortable()->weight('medium')
                    ->description(fn (Oficina $record) => $record->documento),
                TextColumn::make('bloqueada')->label('Acesso')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Bloqueada' : 'Liberada')
                    ->color(fn (bool $state) => $state ? 'danger' : 'success')
                    ->tooltip(fn (Oficina $record) => $record->bloqueio_motivo),
                TextColumn::make('assinatura.situacao')->label('Assinatura')->badge()
                    ->formatStateUsing(fn (string $state) => Assinatura::SITUACOES[$state])
                    ->color(fn (string $state) => Assinatura::CORES[$state])
                    ->description(fn (Oficina $record) => $record->assinatura?->plano_nome)
                    ->tooltip(fn (Oficina $record) => $record->assinatura?->prazo()),
                TextColumn::make('telefone')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('usuarios_ativos')->label('Usuários')->numeric()->sortable(),
                TextColumn::make('os_30_dias')->label('OS em 30 dias')->numeric()->sortable(),
                TextColumn::make('vendas_30_dias')->label('Vendas em 30 dias')->numeric()->sortable(),
                TextColumn::make('ultimo_movimento')->label('Último movimento')->since()->sortable()->placeholder('Nunca')
                    ->tooltip(fn (Oficina $record) => $record->ultimo_movimento?->format('d/m/Y H:i')),
                TextColumn::make('created_at')->label('Cliente desde')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('bloqueada')->label('Acesso')
                    ->placeholder('Todas')->trueLabel('Bloqueadas')->falseLabel('Liberadas'),
                SelectFilter::make('assinatura')->multiple()->options(Assinatura::SITUACOES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['values'] ?? [],
                        fn (Builder $q, array $situacoes) => $q->whereRelation('assinatura', fn (Builder $a) => $a->whereIn('situacao', $situacoes)))),
                Filter::make('paradas')->label('Paradas há mais de '.Oficina::DIAS_PARADA.' dias')
                    ->query(fn (Builder $query) => $query->paradas()),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    AcoesAssinatura::registrarPagamento(),
                    AcoesAssinatura::ajustar(),
                    AcoesOficina::editar(),
                    AcoesOficina::bloquear(),
                    AcoesOficina::desbloquear(),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Bloqueada')
                ->icon(Heroicon::OutlinedLockClosed)->iconColor('danger')
                ->visible(fn (Oficina $record) => $record->bloqueada)
                ->columns(2)
                ->schema([
                    TextEntry::make('bloqueio_motivo')->label('Motivo'),
                    TextEntry::make('bloqueada_em')->label('Desde')->dateTime('d/m/Y H:i'),
                ]),
            Section::make('Assinatura')->columns(['default' => 2, 'md' => 4])
                ->visible(fn (Oficina $record) => $record->assinatura !== null)
                ->schema([
                    TextEntry::make('assinatura.situacao')->label('Situação')->badge()
                        ->formatStateUsing(fn (string $state) => Assinatura::SITUACOES[$state])
                        ->color(fn (string $state) => Assinatura::CORES[$state]),
                    TextEntry::make('assinatura.plano_nome')->label('Plano')
                        ->helperText(fn (Oficina $record) => $record->assinatura->teste ? null : Assinatura::CICLOS[$record->assinatura->ciclo]),
                    TextEntry::make('assinatura.valida_ate')->label('Válida até')->date('d/m/Y')
                        ->helperText(fn (Oficina $record) => $record->assinatura->situacao === 'atrasada'
                            ? 'Suspende em '.$record->assinatura->suspensa_em->format('d/m/Y') : null),
                    TextEntry::make('assinatura.usuarios_ativos')->label('Usuários do plano')
                        ->formatStateUsing(fn (Oficina $record) => "{$record->assinatura->usuarios_ativos} de {$record->assinatura->max_usuarios}"),
                ]),
            Section::make('Cadastro')->columns(['md' => 3])->schema([
                TextEntry::make('documento')->label('CPF ou CNPJ')->placeholder('Não informado')->copyable(),
                TextEntry::make('telefone')->placeholder('Não informado')->copyable(),
                TextEntry::make('created_at')->label('Cliente desde')->date('d/m/Y'),
                TextEntry::make('endereco')->label('Endereço')->placeholder('Não informado')->columnSpanFull(),
            ]),
            Section::make('Uso do sistema')->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('clientes')->label('Clientes cadastrados')->numeric(),
                TextEntry::make('veiculos')->label('Veículos')->numeric(),
                TextEntry::make('os_total')->label('Ordens de serviço')->numeric()
                    ->helperText(fn (Oficina $record) => "{$record->os_30_dias} em 30 dias"),
                TextEntry::make('vendas_total')->label('Vendas de balcão')->numeric()
                    ->helperText(fn (Oficina $record) => "{$record->vendas_30_dias} em 30 dias"),
                TextEntry::make('usuarios_ativos')->label('Usuários ativos')->numeric(),
                TextEntry::make('ultimo_acesso')->label('Último login')->dateTime('d/m/Y H:i')->placeholder('Nunca'),
                TextEntry::make('ultimo_movimento')->label('Última OS ou venda')->dateTime('d/m/Y H:i')->placeholder('Nunca'),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [UsuariosRelationManager::class, CobrancasRelationManager::class, PagamentosRelationManager::class,
            RegistrosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListarOficinas::route('/'),
            'view' => VerOficina::route('/{record}'),
        ];
    }
}
