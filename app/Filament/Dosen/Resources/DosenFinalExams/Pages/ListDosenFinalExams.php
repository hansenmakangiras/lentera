<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenFinalExams\Pages;

use App\Filament\Dosen\Resources\DosenFinalExams\DosenFinalExamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListDosenFinalExams extends ListRecords
{
    protected static string $resource = DosenFinalExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
