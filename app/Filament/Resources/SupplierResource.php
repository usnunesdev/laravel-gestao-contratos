<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Fornecedores';

    protected static ?string $modelLabel = 'fornecedor';

    protected static ?string $pluralModelLabel = 'fornecedores';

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
            TextColumn::make('name')->label('Fornecedor')->searchable()->sortable(),
            TextColumn::make('contracts_count')->label('Contratos')->sortable(),
        ])->recordActions([
            Action::make('edit')->label('Editar')->url(fn (Supplier $record): string => static::getUrl('edit', ['record' => $record]))->visible(fn (Supplier $record): bool => auth()->user()->can('update', $record)),
            Action::make('delete')->label('Excluir')->color('danger')->requiresConfirmation()->visible(fn (Supplier $record): bool => auth()->user()->can('delete', $record))->action(function (Supplier $record): void {
                abort_unless(auth()->user()->can('delete', $record), 403);
                $record->delete();
            }),
        ])->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('contracts');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSuppliers::route('/'), 'create' => Pages\CreateSupplier::route('/create'), 'edit' => Pages\EditSupplier::route('/{record}/edit')];
    }
}
