<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\AuditEvent;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    private string $assignedRole;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->assignedRole = $data['role'];
        unset($data['role']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $changedFields = collect($data)->filter(fn (mixed $value, string $key): bool => in_array($key, ['name', 'email'], true) && $record->getAttribute($key) !== $value)->keys()->values()->all();
            $record->update($data);
            $record->syncRoles([$this->assignedRole]);
            AuditEvent::query()->create([
                'agency_id' => $record->agency_id,
                'actor_id' => auth()->id(),
                'event' => 'user.updated',
                'subject_type' => $record::class,
                'subject_id' => $record->getKey(),
                'changes' => ['fields' => $changedFields, 'role' => ['to' => $this->assignedRole]],
                'occurred_at' => now(),
            ]);

            return $record;
        });
    }
}
