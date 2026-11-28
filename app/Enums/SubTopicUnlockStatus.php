<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubTopicUnlockStatus: string implements HasColor, HasLabel
{
    case TerkunciJadwal = 'terkunci_jadwal';
    case TerkunciPrasyarat = 'terkunci_prasyarat';
    case Terbuka = 'terbuka';
    case MenungguPenilaian = 'menunggu_penilaian';
    case SelesaiLulus = 'selesai_lulus';

    public function getLabel(): string
    {
        return match ($this) {
            self::TerkunciJadwal => 'Terkunci (Menunggu jadwal Kalender Diklat)',
            self::TerkunciPrasyarat => 'Terkunci (Wajib lulus Kuis/Evaluasi Sub Topik sebelumnya)',
            self::Terbuka => 'Terbuka',
            self::MenungguPenilaian => 'Menunggu Penilaian Dosen',
            self::SelesaiLulus => 'Selesai / Lulus',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::TerkunciJadwal => 'gray',
            self::TerkunciPrasyarat => 'danger',
            self::Terbuka => 'info',
            self::MenungguPenilaian => 'warning',
            self::SelesaiLulus => 'success',
        };
    }
}
