<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\PracticeSubmission;
use App\Models\User;

final class PracticeSubmissionPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:PracticeSubmission', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function view(User $user, PracticeSubmission $model): bool
    {
        if ($user->hasRole(UserRole::Taruna->value)) {
            return $model->user_id === $user->id;
        }

        return $this->allows($user, 'View:PracticeSubmission', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:PracticeSubmission', [UserRole::Superadmin, UserRole::Taruna]);
    }

    public function update(User $user): bool
    {
        if ($user->hasRole(UserRole::Dosen->value)) {
            return $this->allows($user, 'nilai_praktik_dan_esai', [UserRole::Dosen]);
        }

        return $this->allows($user, 'Update:PracticeSubmission', [UserRole::Superadmin, UserRole::Dosen]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:PracticeSubmission', [UserRole::Superadmin]);
    }
}
