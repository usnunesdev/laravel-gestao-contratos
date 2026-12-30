<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\AuditEvent;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private string $assignedRole;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->assignedRole = $data['role'];
        unset($data['role']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create($data);
            $user->syncRoles([$this->assignedRole]);
            AuditEvent::query()->create([
                'agency_id' => $user->agency_id,
                'actor_id' => auth()->id(),
                'event' => 'user.created',
                'subject_type' => $user::class,
                'subject_id' => $user->getKey(),
                'changes' => ['role' => ['to' => $this->assignedRole]],
                'occurred_at' => now(),
            ]);

            return $user;
        });
    }
}
