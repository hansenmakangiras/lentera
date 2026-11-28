<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GradingStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $attempt_number
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $submitted_at
 * @property string|null $auto_score
 * @property string|null $essay_score
 * @property string|null $total_score
 * @property bool|null $is_passed
 * @property GradingStatus $grading_status
 * @property CarbonInterface|null $graded_at
 */
final class QuizAttempt extends Model
{
    use HasFactory;
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('penilaian_kuis')
            ->logOnly(['auto_score', 'essay_score', 'total_score', 'is_passed', 'grading_status', 'graded_by', 'graded_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Taruna memulai kuis/evaluasi',
                'updated' => 'Hasil / koreksi esai kuis diperbarui',
                default => "Attempt Kuis ({$eventName})",
            });
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<Cohort, $this>
     */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function taruna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * @return HasMany<QuizAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'auto_score' => 'decimal:2',
            'essay_score' => 'decimal:2',
            'total_score' => 'decimal:2',
            'is_passed' => 'boolean',
            'grading_status' => GradingStatus::class,
            'graded_at' => 'datetime',
        ];
    }
}
