<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AnnouncementPriority: string implements HasColor, HasLabel
{
    case Info = 'info';
    case Penting = 'penting';
    case Mendesak = 'mendesak';

    public function getLabel(): string
    {
        return match ($this) {
            self::Info => 'Informasi',
            self::Penting => 'Penting',
            self::Mendesak => 'Mendesak / Darurat',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Info => 'info',
            self::Penting => 'warning',
            self::Mendesak => 'danger',
        };
    }
}
