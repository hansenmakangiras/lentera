<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum GradingStatus: string implements HasColor, HasLabel
{
    case InProgress = 'in_progress';
    case PendingReview = 'pending_review';
    case Graded = 'graded';

    public function getLabel(): string
    {
        return match ($this) {
            self::InProgress => 'Sedang Dikerjakan',
            self::PendingReview => 'Menunggu Penilaian Dosen',
            self::Graded => 'Sudah Dinilai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InProgress => 'gray',
            self::PendingReview => 'warning',
            self::Graded => 'success',
        };
    }
}
