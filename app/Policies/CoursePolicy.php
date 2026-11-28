<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class CoursePolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:Course', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:Course', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:Course', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:Course', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:Course', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:Course', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }
}
