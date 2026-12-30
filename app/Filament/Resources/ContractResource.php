<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContractResource\Pages;
use App\Models\Agency;
use App\Models\AuditEvent;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Measurement;
use App\Rules\PositiveBrlAmount;
use App\Support\MoneyFormatter;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Select as FormSelect;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContractResource extends Resource
{
    protected static ?string $model = Contract::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Contratos';

    protected static ?string $modelLabel = 'contrato';

    protected static ?string $pluralModelLabel = 'contratos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FormSelect::make('agency_id')->label('Órgão')->options(fn (): array => Agency::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->visible(fn (): bool => auth()->user()->hasRole('administrator'))->required(fn (): bool => auth()->user()->hasRole('administrator'))->disabledOn('edit')->dehydrated(fn (): bool => auth()->user()->hasRole('administrator')),
            TextInput::make('number')->label('Número')->required()->maxLength(40)->rules(fn (Get $get, ?Contract $record): array => [Rule::unique('contracts', 'number')->where(fn ($query) => $query->where('agency_id', $get('agency_id') ?: auth()->user()->agency_id)->where('year', $get('year')))->ignore($record?->getKey())]),
            TextInput::make('year')->label('Ano')->numeric()->required()->minValue(2000)->maxValue(2200)->live(),
            Select::make('supplier_id')->label('Fornecedor')->relationship('supplier', 'name')->searchable()->preload()->required(),
            DatePicker::make('starts_on')->label('Início da vigência')->required(),
            DatePicker::make('ends_on')->label('Fim da vigência')->afterOrEqual('starts_on')->required(),
            TextInput::make('amount_cents')->label('Valor contratado')->prefix('R$')->placeholder('1.234,56')->formatStateUsing(fn ($state): string => $state === null ? '' : MoneyFormatter::formatInput((int) $state))->dehydrateStateUsing(fn (?string $state): int => MoneyFormatter::parseBrl($state ?? ''))->rule(new PositiveBrlAmount)->required(),
            Textarea::make('object')->label('Objeto')->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('number')->label('Contrato')->searchable(),
            TextColumn::make('supplier.name')->label('Fornecedor')->searchable(),
            TextColumn::make('starts_on')->label('Início')->date('d/m/Y'),
            TextColumn::make('ends_on')->label('Fim')->date('d/m/Y')->sortable(),
            TextColumn::make('amount_cents')->label('Valor')->formatStateUsing(fn (int $state): string => MoneyFormatter::formatBrl($state)),
            TextColumn::make('balance_cents')->label('Saldo')->state(fn (Contract $record): int => $record->amount_cents - (int) ($record->executed_cents ?? 0))->formatStateUsing(fn (int $state): string => MoneyFormatter::formatBrl($state)),
            TextColumn::make('pending_measurements_count')->label('Pendentes')->sortable(),
        ])->filters([
            SelectFilter::make('agency_id')->label('Órgão')->relationship('agency', 'name')->visible(fn (): bool => auth()->user()->hasRole('administrator')),
            SelectFilter::make('supplier_id')->label('Fornecedor')->relationship('supplier', 'name'),
            Filter::make('vigency')->label('Vigência')->schema([FormSelect::make('value')->label('Situação')->options(['active' => 'Em vigência', 'upcoming' => 'A iniciar', 'expired' => 'Encerrado'])])->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                'active' => $query->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today()),
                'upcoming' => $query->whereDate('starts_on', '>', today()),
                'expired' => $query->whereDate('ends_on', '<', today()),
                default => $query,
            }),
            Filter::make('period')->label('Período')->schema([DatePicker::make('starts_from')->label('Início a partir de'), DatePicker::make('ends_until')->label('Fim até')])->query(fn (Builder $query, array $data): Builder => $query->when($data['starts_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('starts_on', '>=', $date))->when($data['ends_until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('ends_on', '<=', $date))),
        ])->recordActions([
            Action::make('edit')->label('Abrir')->url(fn (Contract $record): string => static::getUrl('edit', ['record' => $record]))->visible(fn (Contract $record): bool => auth()->user()->can('update', $record)),
            Action::make('history')->label('Histórico')->icon('heroicon-o-clock')->modalHeading(fn (Contract $record): string => 'Histórico · '.$record->number)->modalContent(fn (Contract $record) => view('filament.contract-history', ['events' => self::historyFor($record)]))->modalSubmitAction(false)->modalCancelActionLabel('Fechar'),
            Action::make('delete')->label('Excluir')->color('danger')->requiresConfirmation()->visible(fn (Contract $record): bool => auth()->user()->can('delete', $record))->action(function (Contract $record): void {
                abort_unless(auth()->user()->can('delete', $record), 403);
                DB::transaction(function () use ($record): void {
                    AuditEvent::query()->create(['agency_id' => $record->agency_id, 'actor_id' => auth()->id(), 'event' => 'contract.deleted', 'subject_type' => Contract::class, 'subject_id' => $record->getKey(), 'changes' => ['number' => $record->number], 'occurred_at' => now()]);
                    $record->delete();
                });
            }),
        ])->emptyStateHeading('Nenhum contrato cadastrado')->emptyStateDescription('Ajuste os filtros ou cadastre o primeiro contrato.')->defaultSort('ends_on');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        $query->withSum(['measurements as executed_cents' => fn (Builder $measurements) => $measurements->where('status', 'approved')], 'amount_cents');
        $query->withCount(['measurements as pending_measurements_count' => fn (Builder $measurements) => $measurements->where('status', 'pending')]);

        return $user?->hasRole('administrator') ? $query : $query->where('agency_id', $user?->agency_id);
    }

    private static function historyFor(Contract $contract): Collection
    {
        $measurements = $contract->measurements()->select('id');
        $documents = $contract->documents()->select('id');

        return AuditEvent::query()->with('actor')->where('agency_id', $contract->agency_id)->where(function (Builder $query) use ($contract, $measurements, $documents): void {
            $query->where(fn (Builder $events) => $events->where('subject_type', Contract::class)->where('subject_id', $contract->id))
                ->orWhere(fn (Builder $events) => $events->where('subject_type', Measurement::class)->whereIn('subject_id', $measurements))
                ->orWhere(fn (Builder $events) => $events->where('subject_type', Document::class)->whereIn('subject_id', $documents));
        })->latest('occurred_at')->get();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContracts::route('/'),
            'create' => Pages\CreateContract::route('/create'),
            'edit' => Pages\EditContract::route('/{record}/edit'),
        ];
    }
}
