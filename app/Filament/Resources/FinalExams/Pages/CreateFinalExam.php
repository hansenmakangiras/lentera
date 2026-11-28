<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinalExams\Pages;

use App\Filament\Resources\FinalExams\FinalExamResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateFinalExam extends CreateRecord
{
    protected static string $resource = FinalExamResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
