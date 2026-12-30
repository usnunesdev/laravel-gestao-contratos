<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrator');
    }

    public function view(User $user, User $subject): bool
    {
        return $user->hasRole('administrator');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrator');
    }

    public function update(User $user, User $subject): bool
    {
        return $user->hasRole('administrator');
    }

    public function delete(User $user, User $subject): bool
    {
        return $user->hasRole('administrator')
            && $user->isNot($subject)
            && ! $subject->authoredMeasurements()->exists()
            && ! $subject->decisions()->exists()
            && ! $subject->uploadedDocuments()->exists()
            && ! $subject->auditEvents()->exists();
    }
}
