<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AgencyResource\Pages;
use App\Models\Agency;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AgencyResource extends Resource
{
    protected static ?string $model = Agency::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Órgãos';

    protected static ?string $modelLabel = 'órgão';

    protected static ?string $pluralModelLabel = 'órgãos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Código')->required()->maxLength(30)->unique(ignoreRecord: true)->alphaDash(),
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Código')->searchable()->sortable(),
            TextColumn::make('name')->label('Órgão')->searchable()->sortable(),
            TextColumn::make('users_count')->label('Usuários')->sortable(),
            TextColumn::make('contracts_count')->label('Contratos')->sortable(),
        ])->recordActions([
            Action::make('edit')->label('Editar')->url(fn (Agency $record): string => static::getUrl('edit', ['record' => $record]))->visible(fn (Agency $record): bool => auth()->user()->can('update', $record)),
            Action::make('delete')->label('Excluir')->color('danger')->requiresConfirmation()->visible(fn (Agency $record): bool => auth()->user()->can('delete', $record))->action(function (Agency $record): void {
                abort_unless(auth()->user()->can('delete', $record), 403);
                $record->delete();
            }),
        ])->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['users', 'contracts']);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAgencies::route('/'), 'create' => Pages\CreateAgency::route('/create'), 'edit' => Pages\EditAgency::route('/{record}/edit')];
    }
}
