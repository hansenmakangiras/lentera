<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class LearningMaterialPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:LearningMaterial', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:LearningMaterial', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:LearningMaterial', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:LearningMaterial', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:LearningMaterial', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:LearningMaterial', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }
}
