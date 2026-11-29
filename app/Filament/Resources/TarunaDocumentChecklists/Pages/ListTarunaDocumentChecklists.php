<?php

declare(strict_types=1);

namespace App\Filament\Resources\TarunaDocumentChecklists\Pages;

use App\Filament\Resources\TarunaDocumentChecklists\TarunaDocumentChecklistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListTarunaDocumentChecklists extends ListRecords
{
    protected static string $resource = TarunaDocumentChecklistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
