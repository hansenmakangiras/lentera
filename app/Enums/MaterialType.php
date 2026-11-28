<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MaterialType: string implements HasColor, HasLabel
{
    case Teori = 'teori';
    case Praktik = 'praktik';

    public function getLabel(): string
    {
        return match ($this) {
            self::Teori => 'Teori',
            self::Praktik => 'Praktik',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Teori => 'info',
            self::Praktik => 'warning',
        };
    }
}
