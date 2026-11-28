<?php

declare(strict_types=1);

namespace App\Filament\Resources\LearningMaterials\Pages;

use App\Filament\Resources\LearningMaterials\LearningMaterialResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateLearningMaterial extends CreateRecord
{
    protected static string $resource = LearningMaterialResource::class;
}
