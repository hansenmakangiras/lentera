<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $passing_grade
 * @property int $duration_minutes
 * @property bool $has_practice_component
 * @property int $pg_weight
 * @property int $essay_weight
 * @property int $practice_weight
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 * @property bool $is_published
 */
final class FinalExam extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<FinalExamQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(FinalExamQuestion::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<FinalExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(FinalExamAttempt::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passing_grade' => 'decimal:2',
            'duration_minutes' => 'integer',
            'has_practice_component' => 'boolean',
            'pg_weight' => 'integer',
            'essay_weight' => 'integer',
            'practice_weight' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'is_published' => 'boolean',
        ];
    }
}
