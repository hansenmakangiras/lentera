<?php

declare(strict_types=1);

namespace App\Filament\Resources\Facilities\Pages;

use App\Filament\Resources\Facilities\FacilityResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateFacility extends CreateRecord
{
    protected static string $resource = FacilityResource::class;
}
