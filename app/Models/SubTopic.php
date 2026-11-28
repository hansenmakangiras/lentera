<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $sort_order
 * @property bool $has_mandatory_practice
 */
final class SubTopic extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<Topic, $this>
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /**
     * @return HasMany<LearningMaterial, $this>
     */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class)->orderBy('sort_order');
    }

    /**
     * @return HasOne<LearningMaterial, $this>
     */
    public function learningMaterial(): HasOne
    {
        return $this->hasOne(LearningMaterial::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<TrainingSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(TrainingSchedule::class);
    }

    /**
     * @return HasMany<Quiz, $this>
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * @return HasOne<Quiz, $this>
     */
    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class)->where('is_published', true);
    }

    /**
     * @return HasMany<PracticeSubmission, $this>
     */
    public function practiceSubmissions(): HasMany
    {
        return $this->hasMany(PracticeSubmission::class);
    }

    /**
     * @return HasMany<SubTopicProgress, $this>
     */
    public function progressRecords(): HasMany
    {
        return $this->hasMany(SubTopicProgress::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'has_mandatory_practice' => 'boolean',
        ];
    }
}
