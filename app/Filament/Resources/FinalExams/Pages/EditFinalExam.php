<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinalExams\Pages;

use App\Filament\Resources\FinalExams\FinalExamResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditFinalExam extends EditRecord
{
    protected static string $resource = FinalExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
