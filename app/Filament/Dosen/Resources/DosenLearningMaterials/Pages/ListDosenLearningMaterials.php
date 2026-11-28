<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenLearningMaterials\Pages;

use App\Filament\Dosen\Resources\DosenLearningMaterials\DosenLearningMaterialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListDosenLearningMaterials extends ListRecords
{
    protected static string $resource = DosenLearningMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
