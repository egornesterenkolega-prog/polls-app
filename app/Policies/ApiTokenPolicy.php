<?php

namespace App\Policies;

use App\Models\User;

/** Токены доступны только администратору. */
class ApiTokenPolicy extends AdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
