<?php

namespace App\Policies;

use App\Models\Intervention;
use App\Models\User;

class InterventionPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Intervention $intervention): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Intervention $intervention): bool
    {
        return $intervention->user_id === $user->id;
    }

    public function delete(User $user, Intervention $intervention): bool
    {
        return $intervention->user_id === $user->id;
    }
}
