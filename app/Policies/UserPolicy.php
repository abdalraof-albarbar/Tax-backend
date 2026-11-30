<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->role === 'admin'
            || ($actor->role === 'supervisor' && $target->role === 'inspector');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->role === 'admin';
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->role === 'admin' && ! $actor->is($target);
    }
}
