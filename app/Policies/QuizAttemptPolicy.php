<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\QuizAttempt;
use App\Models\User;

final class QuizAttemptPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:QuizAttempt', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function view(User $user, QuizAttempt $model): bool
    {
        if ($user->hasRole(UserRole::Taruna->value)) {
            return $model->user_id === $user->id;
        }

        return $this->allows($user, 'View:QuizAttempt', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'nilai_praktik_dan_esai', [UserRole::Superadmin, UserRole::Dosen]);
    }
}
