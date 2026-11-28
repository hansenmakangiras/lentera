<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenQuizzes\Pages;

use App\Filament\Dosen\Resources\DosenQuizzes\DosenQuizResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditDosenQuiz extends EditRecord
{
    protected static string $resource = DosenQuizResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
