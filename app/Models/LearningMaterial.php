<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MaterialType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property MaterialType $material_type
 * @property int $sort_order
 * @property bool $is_published
 */
final class LearningMaterial extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<SubTopic, $this>
     */
    public function subTopic(): BelongsTo
    {
        return $this->belongsTo(SubTopic::class);
    }

    /**
     * @return HasMany<MaterialIllustration, $this>
     */
    public function illustrations(): HasMany
    {
        return $this->hasMany(MaterialIllustration::class)->orderBy('sort_order');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'material_type' => MaterialType::class,
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
