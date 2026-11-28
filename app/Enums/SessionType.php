<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SessionType: string implements HasColor, HasLabel
{
    case Teori = 'teori';
    case Praktik = 'praktik';
    case Evaluasi = 'evaluasi';
    case UjianAkhir = 'ujian_akhir';

    public function getLabel(): string
    {
        return match ($this) {
            self::Teori => 'Teori',
            self::Praktik => 'Praktik',
            self::Evaluasi => 'Evaluasi / Kuis',
            self::UjianAkhir => 'Ujian Akhir',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Teori => 'info',
            self::Praktik => 'warning',
            self::Evaluasi => 'primary',
            self::UjianAkhir => 'danger',
        };
    }
}
