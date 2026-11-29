<?php

declare(strict_types=1);

namespace App\Filament\Resources\CohortAnnouncements\Pages;

use App\Filament\Resources\CohortAnnouncements\CohortAnnouncementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditCohortAnnouncement extends EditRecord
{
    protected static string $resource = CohortAnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
