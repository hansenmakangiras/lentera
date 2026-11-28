<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FacilityType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property FacilityType $type
 * @property int|null $capacity
 * @property bool $is_active
 */
final class Facility extends Model
{
    use HasFactory;

    /**
     * @return HasMany<TrainingSchedule, $this>
     */
    public function trainingSchedules(): HasMany
    {
        return $this->hasMany(TrainingSchedule::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FacilityType::class,
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
