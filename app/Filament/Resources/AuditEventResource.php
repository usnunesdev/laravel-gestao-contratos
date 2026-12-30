<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditEventResource\Pages;
use App\Models\AuditEvent;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditEventResource extends Resource
{
    protected static ?string $model = AuditEvent::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Histórico';

    protected static ?string $modelLabel = 'evento';

    protected static ?string $pluralModelLabel = 'histórico';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('occurred_at')->label('Data e hora')->dateTime('d/m/Y H:i:s')->sortable(),
            TextColumn::make('event')->label('Evento')->formatStateUsing(fn (string $state): string => match ($state) {
                'measurement.submitted' => 'Medição enviada',
                'measurement.approved' => 'Medição aprovada',
                'measurement.rejected' => 'Medição recusada',
                'document.uploaded' => 'Documento anexado',
                'contract.created' => 'Contrato cadastrado',
                'contract.updated' => 'Contrato alterado',
                'contract.deleted' => 'Contrato excluído',
                'user.created' => 'Usuário cadastrado',
                'user.updated' => 'Perfil de usuário alterado',
                'user.deleted' => 'Usuário excluído',
                default => $state,
            }),
            TextColumn::make('subject_id')->label('Registro'),
            TextColumn::make('actor.name')->label('Responsável')->placeholder('Conta removida'),
        ])->defaultSort('occurred_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return $user?->hasRole('administrator') ? parent::getEloquentQuery() : parent::getEloquentQuery()->where('agency_id', $user?->agency_id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditEvents::route('/')];
    }
}
