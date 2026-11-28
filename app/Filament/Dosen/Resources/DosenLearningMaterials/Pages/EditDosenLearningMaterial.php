<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenLearningMaterials\Pages;

use App\Filament\Dosen\Resources\DosenLearningMaterials\DosenLearningMaterialResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditDosenLearningMaterial extends EditRecord
{
    protected static string $resource = DosenLearningMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
