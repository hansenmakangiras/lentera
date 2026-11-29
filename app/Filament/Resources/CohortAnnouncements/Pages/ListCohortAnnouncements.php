<?php

declare(strict_types=1);

namespace App\Filament\Resources\CohortAnnouncements\Pages;

use App\Filament\Resources\CohortAnnouncements\CohortAnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListCohortAnnouncements extends ListRecords
{
    protected static string $resource = CohortAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
