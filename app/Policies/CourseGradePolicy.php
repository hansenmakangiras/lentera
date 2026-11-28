<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\CourseGrade;
use App\Models\User;

final class CourseGradePolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:CourseGrade', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function view(User $user, CourseGrade $model): bool
    {
        if ($user->hasRole(UserRole::Taruna->value)) {
            return $model->user_id === $user->id;
        }

        return $this->allows($user, 'View:CourseGrade', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }
}
