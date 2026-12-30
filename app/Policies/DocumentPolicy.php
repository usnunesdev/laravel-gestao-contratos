<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector', 'viewer']);
    }

    public function view(User $user, Document $document): bool
    {
        return $user->hasRole('administrator') || $user->agency_id === $document->contract->agency_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector']);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasAnyRole(['administrator', 'manager']) && $user->agency_id === $document->contract->agency_id;
    }
}
