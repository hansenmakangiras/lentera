<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenFinalExams\Pages;

use App\Filament\Dosen\Resources\DosenFinalExams\DosenFinalExamResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditDosenFinalExam extends EditRecord
{
    protected static string $resource = DosenFinalExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
