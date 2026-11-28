<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class FinalExamPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:FinalExam', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:FinalExam', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:FinalExam', [UserRole::Superadmin, UserRole::Dosen]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:FinalExam', [UserRole::Superadmin, UserRole::Dosen]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:FinalExam', [UserRole::Superadmin, UserRole::Dosen]);
    }
}
