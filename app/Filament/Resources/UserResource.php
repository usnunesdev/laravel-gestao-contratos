<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Agency;
use App\Models\AuditEvent;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Usuários';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $pluralModelLabel = 'usuários';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('agency_id')->label('Órgão')->options(fn (): array => Agency::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->required()->disabledOn('edit')->dehydrated(),
            Select::make('role')->label('Perfil')->options(['administrator' => 'Administrador', 'manager' => 'Gestor', 'inspector' => 'Fiscal', 'viewer' => 'Consulta'])->required(),
            TextInput::make('password')->label('Senha')->password()->revealable()->minLength(12)->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn (?string $state): bool => filled($state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nome')->searchable()->sortable(),
            TextColumn::make('email')->label('E-mail')->searchable(),
            TextColumn::make('agency.name')->label('Órgão')->sortable(),
            TextColumn::make('roles.name')->label('Perfil')->badge(),
        ])->recordActions([
            Action::make('edit')->label('Editar')->url(fn (User $record): string => static::getUrl('edit', ['record' => $record]))->visible(fn (User $record): bool => auth()->user()->can('update', $record)),
            Action::make('delete')->label('Excluir')->color('danger')->requiresConfirmation()->visible(fn (User $record): bool => auth()->user()->can('delete', $record))->action(function (User $record): void {
                abort_unless(auth()->user()->can('delete', $record), 403);
                DB::transaction(function () use ($record): void {
                    AuditEvent::query()->create(['agency_id' => $record->agency_id, 'actor_id' => auth()->id(), 'event' => 'user.deleted', 'subject_type' => User::class, 'subject_id' => $record->getKey(), 'changes' => [], 'occurred_at' => now()]);
                    $record->delete();
                });
            }),
        ])->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['agency', 'roles']);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListUsers::route('/'), 'create' => Pages\CreateUser::route('/create'), 'edit' => Pages\EditUser::route('/{record}/edit')];
    }
}
