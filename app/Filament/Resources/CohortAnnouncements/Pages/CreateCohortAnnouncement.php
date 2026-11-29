<?php

declare(strict_types=1);

namespace App\Filament\Resources\CohortAnnouncements\Pages;

use App\Filament\Resources\CohortAnnouncements\CohortAnnouncementResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateCohortAnnouncement extends CreateRecord
{
    protected static string $resource = CohortAnnouncementResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();

        return $data;
    }
}
