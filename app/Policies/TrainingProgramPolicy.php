<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class TrainingProgramPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:TrainingProgram', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:TrainingProgram', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:TrainingProgram', [UserRole::Superadmin]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:TrainingProgram', [UserRole::Superadmin]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:TrainingProgram', [UserRole::Superadmin]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:TrainingProgram', [UserRole::Superadmin]);
    }
}
