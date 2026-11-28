<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class UserPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:User', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:User', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:User', [UserRole::Superadmin]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:User', [UserRole::Superadmin]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:User', [UserRole::Superadmin]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:User', [UserRole::Superadmin]);
    }
}
