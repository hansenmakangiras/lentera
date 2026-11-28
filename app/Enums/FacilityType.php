<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum FacilityType: string implements HasColor, HasLabel
{
    case RuangKelas = 'ruang_kelas';
    case KolamLatih = 'kolam_latih';
    case FireGround = 'fire_ground';
    case LabMedis = 'lab_medis';
    case FullMissionBridgeSimulator = 'fmbs';
    case EngineRoomSimulator = 'ers';
    case LabGmdssEcdis = 'lab_gmdss_ecdis';

    public function getLabel(): string
    {
        return match ($this) {
            self::RuangKelas => 'Ruang Kelas',
            self::KolamLatih => 'Kolam Latih / Survival',
            self::FireGround => 'Fire Ground',
            self::LabMedis => 'Lab P3K / Medis',
            self::FullMissionBridgeSimulator => 'Full Mission Bridge Simulator',
            self::EngineRoomSimulator => 'Engine Room Simulator',
            self::LabGmdssEcdis => 'Lab GMDSS / ECDIS',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::RuangKelas => 'gray',
            self::KolamLatih => 'info',
            self::FireGround => 'danger',
            self::LabMedis => 'success',
            self::FullMissionBridgeSimulator, self::EngineRoomSimulator, self::LabGmdssEcdis => 'warning',
        };
    }
}
