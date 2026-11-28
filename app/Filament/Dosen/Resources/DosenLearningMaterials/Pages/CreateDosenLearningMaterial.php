<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenLearningMaterials\Pages;

use App\Filament\Dosen\Resources\DosenLearningMaterials\DosenLearningMaterialResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateDosenLearningMaterial extends CreateRecord
{
    protected static string $resource = DosenLearningMaterialResource::class;
}
