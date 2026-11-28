<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string|null $score
 * @property bool|null $is_passed
 * @property CarbonInterface|null $graded_at
 * @property CarbonInterface|null $submitted_at
 */
final class PracticeSubmission extends Model
{
    use HasFactory;
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('penilaian_praktik')
            ->logOnly(['score', 'is_passed', 'evaluation_notes', 'graded_by', 'graded_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Taruna mengunggah bukti praktik',
                'updated' => 'Nilai / status praktik diperbarui oleh Dosen',
                default => "Praktik ({$eventName})",
            });
    }

    /**
     * @return BelongsTo<Cohort, $this>
     */
    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    /**
     * @return BelongsTo<SubTopic, $this>
     */
    public function subTopic(): BelongsTo
    {
        return $this->belongsTo(SubTopic::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function taruna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<TrainingSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TrainingSchedule::class, 'training_schedule_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    protected static function booted(): void
    {
        self::creating(function (self $model): void {
            if (empty($model->original_filename) && ! empty($model->file_path)) {
                $model->original_filename = basename($model->file_path);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'is_passed' => 'boolean',
            'graded_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }
}
