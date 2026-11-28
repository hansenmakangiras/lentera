<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class QuizPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:Quiz', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:Quiz', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:Quiz', [UserRole::Superadmin, UserRole::Dosen]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:Quiz', [UserRole::Superadmin, UserRole::Dosen]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:Quiz', [UserRole::Superadmin, UserRole::Dosen]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:Quiz', [UserRole::Superadmin, UserRole::Dosen]);
    }
}
