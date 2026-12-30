<?php

namespace App\Filament\Resources\MeasurementResource\Pages;

use App\Filament\Resources\MeasurementResource;
use App\Models\Contract;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateMeasurement extends CreateRecord
{
    protected static string $resource = MeasurementResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(auth()->user()->hasRole('inspector'), 403);
        $data['author_id'] = auth()->id();

        return DB::transaction(function () use ($data): Model {
            $contract = Contract::query()->where('agency_id', auth()->user()->agency_id)->lockForUpdate()->findOrFail($data['contract_id']);
            $data['number'] = ((int) $contract->measurements()->max('number')) + 1;

            return $contract->measurements()->create($data);
        });
    }
}
