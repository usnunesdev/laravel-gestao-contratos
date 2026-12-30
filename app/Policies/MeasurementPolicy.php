<?php

namespace App\Policies;

use App\Models\Measurement;
use App\Models\User;

class MeasurementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector', 'viewer']);
    }

    public function view(User $user, Measurement $measurement): bool
    {
        return $user->hasRole('administrator') || $user->agency_id === $measurement->contract->agency_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('inspector');
    }

    public function update(User $user, Measurement $measurement): bool
    {
        return $user->hasRole('inspector') && $user->agency_id === $measurement->contract->agency_id && $user->getKey() === $measurement->author_id && $measurement->status === 'draft';
    }

    public function delete(User $user, Measurement $measurement): bool
    {
        return $this->update($user, $measurement);
    }

    public function decide(User $user, Measurement $measurement): bool
    {
        return $user->hasRole('manager') && $user->agency_id === $measurement->contract->agency_id && $user->getKey() !== $measurement->author_id && $measurement->status === 'pending';
    }
}
