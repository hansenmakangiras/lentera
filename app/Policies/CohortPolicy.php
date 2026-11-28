<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\User;

final class CohortPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:Cohort', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Taruna]);
    }

    public function view(User $user, Cohort $model): bool
    {
        if ($user->hasRole(UserRole::Taruna->value)) {
            return $model->tarunas()->where('users.id', $user->id)->exists();
        }

        return $this->allows($user, 'View:Cohort', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:Cohort', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:Cohort', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:Cohort', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:Cohort', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }
}
