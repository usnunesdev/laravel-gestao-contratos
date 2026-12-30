<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector', 'viewer']);
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->hasAnyRole(['administrator', 'manager', 'inspector', 'viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrator');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->hasRole('administrator');
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->hasRole('administrator') && ! $supplier->contracts()->exists();
    }
}
