<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenCourses\Pages;

use App\Filament\Dosen\Resources\DosenCourses\DosenCourseResource;
use Filament\Resources\Pages\ListRecords;

final class ListDosenCourses extends ListRecords
{
    protected static string $resource = DosenCourseResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
