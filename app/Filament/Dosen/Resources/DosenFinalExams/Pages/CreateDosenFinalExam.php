<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenFinalExams\Pages;

use App\Filament\Dosen\Resources\DosenFinalExams\DosenFinalExamResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateDosenFinalExam extends CreateRecord
{
    protected static string $resource = DosenFinalExamResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
