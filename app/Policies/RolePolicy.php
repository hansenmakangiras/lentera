<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class RolePolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:Role', [UserRole::Superadmin]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:Role', [UserRole::Superadmin]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:Role', [UserRole::Superadmin]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:Role', [UserRole::Superadmin]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:Role', [UserRole::Superadmin]);
    }
}
