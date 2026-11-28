<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class FacilityPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:Facility', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:Facility', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:Facility', [UserRole::Superadmin]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:Facility', [UserRole::Superadmin]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:Facility', [UserRole::Superadmin]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:Facility', [UserRole::Superadmin]);
    }
}
