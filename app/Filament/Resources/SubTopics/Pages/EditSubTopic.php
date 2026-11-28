<?php

declare(strict_types=1);

namespace App\Filament\Resources\SubTopics\Pages;

use App\Filament\Resources\SubTopics\SubTopicResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditSubTopic extends EditRecord
{
    protected static string $resource = SubTopicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
