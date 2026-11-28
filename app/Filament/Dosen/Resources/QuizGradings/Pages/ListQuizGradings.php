<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\QuizGradings\Pages;

use App\Filament\Dosen\Resources\QuizGradings\QuizGradingResource;
use Filament\Resources\Pages\ListRecords;

final class ListQuizGradings extends ListRecords
{
    protected static string $resource = QuizGradingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
