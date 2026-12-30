<?php

namespace App\Filament\Resources;

use App\Actions\Measurements\ApproveMeasurement;
use App\Actions\Measurements\RejectMeasurement;
use App\Actions\Measurements\SubmitMeasurement;
use App\Filament\Resources\MeasurementResource\Pages;
use App\Models\Contract;
use App\Models\Measurement;
use App\Rules\PositiveBrlAmount;
use App\Support\MoneyFormatter;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class MeasurementResource extends Resource
{
    protected static ?string $model = Measurement::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Medições';

    protected static ?string $modelLabel = 'medição';

    protected static ?string $pluralModelLabel = 'medições';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('contract_id')->label('Contrato')->options(fn () => Contract::query()->where('agency_id', auth()->user()->agency_id)->orderBy('number')->get()->mapWithKeys(fn (Contract $contract): array => [$contract->id => $contract->number.' — '.$contract->object]))->searchable()->required(),
            DatePicker::make('service_date')->label('Data do serviço')->required()->maxDate(today()),
            TextInput::make('amount_cents')->label('Valor da medição')->prefix('R$')->placeholder('1.234,56')->formatStateUsing(fn ($state): string => $state === null ? '' : MoneyFormatter::formatInput((int) $state))->dehydrateStateUsing(fn (?string $state): int => MoneyFormatter::parseBrl($state ?? ''))->rule(new PositiveBrlAmount)->required(),
            Textarea::make('description')->label('Descrição')->required()->maxLength(1000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('contract.number')->label('Contrato')->searchable(),
            TextColumn::make('number')->label('Medição'),
            TextColumn::make('service_date')->label('Serviço')->date('d/m/Y')->sortable(),
            TextColumn::make('amount_cents')->label('Valor')->formatStateUsing(fn (int $state): string => MoneyFormatter::formatBrl($state)),
            TextColumn::make('status')->label('Situação')->badge()->color(fn (string $state): string => match ($state) {
                'approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning', default => 'gray'
            }),
            TextColumn::make('author.name')->label('Responsável'),
        ])->filters([SelectFilter::make('status')->options(['draft' => 'Rascunho', 'pending' => 'Pendente', 'approved' => 'Aprovada', 'rejected' => 'Recusada'])])
            ->recordActions([
                Action::make('submit')->label('Enviar para análise')->visible(fn (Measurement $record): bool => auth()->user()->hasRole('inspector') && $record->author_id === auth()->id() && $record->status === 'draft')
                    ->requiresConfirmation()->action(function (Measurement $record): void {
                        try {
                            app(SubmitMeasurement::class)->handle(auth()->user(), $record);
                            Notification::make()->title('Medição enviada para análise.')->success()->send();
                        } catch (ValidationException $exception) {
                            Notification::make()->title($exception->errors()['service_date'][0] ?? $exception->errors()['measurement'][0] ?? 'Não foi possível enviar a medição.')->danger()->send();
                        }
                    }),
                Action::make('edit')->label('Editar rascunho')->url(fn (Measurement $record): string => static::getUrl('edit', ['record' => $record]))->visible(fn (Measurement $record): bool => auth()->user()->can('update', $record)),
                Action::make('approve')->label('Aprovar')->color('success')->visible(fn (Measurement $record): bool => auth()->user()->hasRole('manager') && $record->status === 'pending' && $record->author_id !== auth()->id())
                    ->requiresConfirmation()->action(function (Measurement $record): void {
                        try {
                            app(ApproveMeasurement::class)->handle(auth()->user(), $record);
                            Notification::make()->title('Medição aprovada.')->success()->send();
                        } catch (ValidationException $exception) {
                            Notification::make()->title($exception->errors()['measurement'][0] ?? 'Não foi possível aprovar a medição.')->danger()->send();
                        }
                    }),
                Action::make('reject')->label('Recusar')->color('danger')->visible(fn (Measurement $record): bool => auth()->user()->hasRole('manager') && $record->status === 'pending' && $record->author_id !== auth()->id())
                    ->schema([Textarea::make('reason')->label('Motivo')->required()->minLength(10)])
                    ->action(fn (Measurement $record, array $data) => app(RejectMeasurement::class)->handle(auth()->user(), $record, $data['reason'])),
            ])->emptyStateHeading('Nenhuma medição encontrada')->emptyStateDescription('Ajuste os filtros ou registre uma nova medição.');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return $user?->hasRole('administrator') ? parent::getEloquentQuery() : parent::getEloquentQuery()->whereHas('contract', fn (Builder $query) => $query->where('agency_id', $user?->agency_id));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMeasurements::route('/'),
            'create' => Pages\CreateMeasurement::route('/create'),
            'edit' => Pages\EditMeasurement::route('/{record}/edit'),
        ];
    }
}
