<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\AuthorizesWithShield;
use App\Enums\UserRole;
use App\Models\User;

final class TarunaDocumentChecklistPolicy
{
    use AuthorizesWithShield;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'ViewAny:TarunaDocumentChecklist', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function view(User $user): bool
    {
        return $this->allows($user, 'View:TarunaDocumentChecklist', [UserRole::Superadmin, UserRole::AdminAkademik, UserRole::Dosen, UserRole::Taruna]);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'Create:TarunaDocumentChecklist', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function update(User $user): bool
    {
        return $this->allows($user, 'Update:TarunaDocumentChecklist', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function delete(User $user): bool
    {
        return $this->allows($user, 'Delete:TarunaDocumentChecklist', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'DeleteAny:TarunaDocumentChecklist', [UserRole::Superadmin, UserRole::AdminAkademik]);
    }
}
