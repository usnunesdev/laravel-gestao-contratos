<?php

namespace App\Filament\Resources\DocumentResource\Pages;

use App\Actions\Documents\StoreContractDocument;
use App\Filament\Resources\DocumentResource;
use App\Models\Contract;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $contractQuery = Contract::query();
        if (! auth()->user()->hasRole('administrator')) {
            $contractQuery->where('agency_id', auth()->user()->agency_id);
        }
        $contract = $contractQuery->findOrFail($data['contract_id']);
        if (! empty($data['measurement_id'])) {
            abort_unless($contract->measurements()->whereKey($data['measurement_id'])->exists(), 422);
        }

        abort_unless($data['upload'] instanceof UploadedFile, 422);

        return app(StoreContractDocument::class)->handle(auth()->user(), $contract, $data['upload'], ! empty($data['measurement_id']) ? $contract->measurements()->findOrFail($data['measurement_id']) : null);
    }
}
