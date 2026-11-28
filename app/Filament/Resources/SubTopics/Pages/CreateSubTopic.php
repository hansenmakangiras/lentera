<?php

declare(strict_types=1);

namespace App\Filament\Resources\SubTopics\Pages;

use App\Filament\Resources\SubTopics\SubTopicResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateSubTopic extends CreateRecord
{
    protected static string $resource = SubTopicResource::class;
}
