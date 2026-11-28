<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\PracticeGradings\Pages;

use App\Filament\Dosen\Resources\PracticeGradings\PracticeGradingResource;
use Filament\Resources\Pages\ListRecords;

final class ListPracticeGradings extends ListRecords
{
    protected static string $resource = PracticeGradingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
