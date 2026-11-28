<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Superadmin = 'superadmin';
    case AdminAkademik = 'admin_akademik';
    case Dosen = 'dosen';
    case Taruna = 'taruna';

    public function getLabel(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::AdminAkademik => 'Admin Akademik',
            self::Dosen => 'Dosen / Instruktur',
            self::Taruna => 'Taruna / Catar(i)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Superadmin => 'danger',
            self::AdminAkademik => 'warning',
            self::Dosen => 'info',
            self::Taruna => 'success',
        };
    }

    public function panelPath(): string
    {
        return match ($this) {
            self::Superadmin, self::AdminAkademik => '/admin',
            self::Dosen => '/dosen',
            self::Taruna => '/taruna',
        };
    }
}
