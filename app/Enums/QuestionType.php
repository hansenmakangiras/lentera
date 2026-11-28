<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasColor, HasLabel
{
    case MultipleChoice = 'multiple_choice';
    case Essay = 'essay';

    public function getLabel(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Pilihan Ganda',
            self::Essay => 'Esai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MultipleChoice => 'info',
            self::Essay => 'warning',
        };
    }
}
