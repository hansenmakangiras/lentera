<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class ActivityPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'lihat_audit_log', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'lihat_audit_log', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }
}
