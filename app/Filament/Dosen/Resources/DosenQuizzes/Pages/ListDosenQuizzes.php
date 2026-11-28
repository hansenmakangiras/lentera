<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenQuizzes\Pages;

use App\Filament\Dosen\Resources\DosenQuizzes\DosenQuizResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListDosenQuizzes extends ListRecords
{
    protected static string $resource = DosenQuizResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
