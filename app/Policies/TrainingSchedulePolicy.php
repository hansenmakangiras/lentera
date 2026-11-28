<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class TrainingSchedulePolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:TrainingSchedule', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:TrainingSchedule', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:TrainingSchedule', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:TrainingSchedule', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:TrainingSchedule', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:TrainingSchedule', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }
}
