<?php

declare(strict_types=1);

namespace App\Filament\Resources\Cohorts\Pages;

use App\Filament\Resources\Cohorts\CohortResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateCohort extends CreateRecord
{
    protected static string $resource = CohortResource::class;
}
