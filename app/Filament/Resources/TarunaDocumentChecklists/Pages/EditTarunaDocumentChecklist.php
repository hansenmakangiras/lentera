<?php

declare(strict_types=1);

namespace App\Filament\Resources\TarunaDocumentChecklists\Pages;

use App\Filament\Resources\TarunaDocumentChecklists\TarunaDocumentChecklistResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditTarunaDocumentChecklist extends EditRecord
{
    protected static string $resource = TarunaDocumentChecklistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
