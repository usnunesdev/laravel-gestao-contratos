<?php

namespace App\Policies;

use App\Models\Contract;
use App\Models\User;

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector', 'viewer']);
    }

    public function view(User $user, Contract $contract): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector', 'viewer']) && ($user->hasRole('administrator') || $user->agency_id === $contract->agency_id);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrator', 'inspector']);
    }

    public function update(User $user, Contract $contract): bool
    {
        return $user->hasAnyRole(['administrator', 'inspector']) && ($user->hasRole('administrator') || $user->agency_id === $contract->agency_id) && ! $contract->measurements()->exists();
    }

    public function delete(User $user, Contract $contract): bool
    {
        return $user->hasRole('administrator') && ! $contract->measurements()->exists() && ! $contract->documents()->exists();
    }
}
