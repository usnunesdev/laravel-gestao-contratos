<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DocumentResource\Pages;
use App\Models\Contract;
use App\Models\Document;
use App\Models\Measurement;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-clip';

    protected static ?string $navigationLabel = 'Documentos';

    protected static ?string $modelLabel = 'documento';

    protected static ?string $pluralModelLabel = 'documentos';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('contract_id')->label('Contrato')->options(fn () => (auth()->user()->hasRole('administrator') ? Contract::query() : Contract::query()->where('agency_id', auth()->user()->agency_id))->orderBy('number')->get()->mapWithKeys(fn (Contract $contract): array => [$contract->id => $contract->number.' — '.$contract->object]))->searchable()->required()->live(),
            Select::make('measurement_id')->label('Medição')->options(fn (Get $get): array => Measurement::query()->where('contract_id', $get('contract_id'))->whereHas('contract', fn (Builder $query) => auth()->user()->hasRole('administrator') ? $query : $query->where('agency_id', auth()->user()->agency_id))->orderBy('number')->get()->mapWithKeys(fn (Measurement $measurement): array => [$measurement->id => 'Medição '.$measurement->number])->all())->searchable()->visible(fn (Get $get): bool => filled($get('contract_id'))),
            FileUpload::make('upload')->label('Arquivo')->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(5120)->storeFiles(false)->required()->helperText('PDF, JPEG ou PNG de até 5 MiB. O arquivo fica em armazenamento privado.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('original_name')->label('Arquivo')->searchable()->wrap(),
            TextColumn::make('contract.number')->label('Contrato')->sortable(),
            TextColumn::make('measurement.number')->label('Medição')->placeholder('Contrato'),
            TextColumn::make('size_bytes')->label('Tamanho')->formatStateUsing(fn (int $state): string => number_format($state / 1024, 0, ',', '.').' KB'),
            TextColumn::make('uploader.name')->label('Enviado por'),
            TextColumn::make('created_at')->label('Enviado em')->dateTime('d/m/Y H:i')->sortable(),
        ])->recordActions([
            Action::make('download')->label('Baixar')->icon('heroicon-o-arrow-down-tray')->url(fn (Document $record): string => route('documents.download', $record)),
        ])->emptyStateHeading('Nenhum documento anexado')->emptyStateDescription('Anexe um arquivo de contrato ou medição para começar.')->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return $user?->hasRole('administrator') ? parent::getEloquentQuery() : parent::getEloquentQuery()->whereHas('contract', fn (Builder $query) => $query->where('agency_id', $user?->agency_id));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListDocuments::route('/'), 'create' => Pages\CreateDocument::route('/create')];
    }
}
