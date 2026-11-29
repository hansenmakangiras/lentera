<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class SessionAttendancePolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:SessionAttendance', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:SessionAttendance', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:SessionAttendance', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:SessionAttendance', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:SessionAttendance', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:SessionAttendance', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }
}
