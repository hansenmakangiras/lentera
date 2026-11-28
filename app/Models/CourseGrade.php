<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string|null $teori_kuis_score
 * @property string|null $praktik_score
 * @property string|null $ujian_akhir_score
 * @property string|null $final_score
 * @property bool $is_passed
 * @property CarbonInterface|null $calculated_at
 */
final class CourseGrade extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('nilai_akhir')
            ->logOnly(['teori_kuis_score', 'praktik_score', 'ujian_akhir_score', 'final_score', 'is_passed'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Rekap Nilai Akhir mata pelajaran dibuat',
                'updated' => 'Rekap Nilai Akhir mata pelajaran diperbarui',
                default => "Nilai Akhir ({$eventName})",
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
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function taruna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getTheoryScoreAttribute(): mixed
    {
        return $this->teori_kuis_score;
    }

    public function getPracticalScoreAttribute(): mixed
    {
        return $this->praktik_score;
    }

    public function getFinalExamScoreAttribute(): mixed
    {
        return $this->ujian_akhir_score;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'teori_kuis_score' => 'decimal:2',
            'praktik_score' => 'decimal:2',
            'ujian_akhir_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'is_passed' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }
}
