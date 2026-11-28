<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

trait AuthorizesWithShield
{
    private function allows(User $user, string $permission, array $fallbackRoles = []): bool
    {
        if ($user->hasRole(UserRole::Superadmin->value)) {
            return true;
        }

        try {
            return $user->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist) {
            return $fallbackRoles !== [] && $user->hasAnyRole(
                array_map(fn (UserRole $r): string => $r->value, $fallbackRoles)
            );
        }
    }
}
