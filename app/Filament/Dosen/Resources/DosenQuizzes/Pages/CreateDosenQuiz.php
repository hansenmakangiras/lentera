<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenQuizzes\Pages;

use App\Filament\Dosen\Resources\DosenQuizzes\DosenQuizResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateDosenQuiz extends CreateRecord
{
    protected static string $resource = DosenQuizResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
