<?php

declare(strict_types=1);

namespace App\Filament\Resources\TarunaDocumentChecklists\Pages;

use App\Filament\Resources\TarunaDocumentChecklists\TarunaDocumentChecklistResource;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\CreateRecord;

final class CreateTarunaDocumentChecklist extends CreateRecord
{
    protected static string $resource = TarunaDocumentChecklistResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if ((bool) ($data['is_verified'] ?? false)) {
            $data['verified_by'] = auth()->id();
            $data['verified_at'] = CarbonImmutable::now('Asia/Makassar');
        }

        return $data;
    }
}
