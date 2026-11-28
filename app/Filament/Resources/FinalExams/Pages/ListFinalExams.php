<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinalExams\Pages;

use App\Filament\Resources\FinalExams\FinalExamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListFinalExams extends ListRecords
{
    protected static string $resource = FinalExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
