<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\FinalExamGradings\Pages;

use App\Filament\Dosen\Resources\FinalExamGradings\FinalExamGradingResource;
use Filament\Resources\Pages\ListRecords;

final class ListFinalExamGradings extends ListRecords
{
    protected static string $resource = FinalExamGradingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
