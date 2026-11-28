<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CohortStatus: string implements HasColor, HasLabel
{
    case Terjadwal = 'terjadwal';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Terjadwal => 'Terjadwal',
            self::Berjalan => 'Sedang Berjalan',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Terjadwal => 'info',
            self::Berjalan => 'warning',
            self::Selesai => 'success',
            self::Dibatalkan => 'danger',
        };
    }
}
