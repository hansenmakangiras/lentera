<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\FinalExamAttempt;
use App\Models\User;

final class FinalExamAttemptPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:FinalExamAttempt', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function view(User $user, FinalExamAttempt $model): bool
    {
        if ($user->hasRole(UserRole::Taruna->value)) {
            return $model->user_id === $user->id;
        }

        return $this->allows($user, 'View:FinalExamAttempt', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'nilai_praktik_dan_esai', [UserRole::Superadmin, UserRole::Dosen]);
    }
}
