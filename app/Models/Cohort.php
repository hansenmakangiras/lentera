<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CohortStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface $tanggal_mulai
 * @property CarbonInterface $tanggal_selesai
 * @property CohortStatus $status
 */
final class Cohort extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<TrainingProgram, $this>
     */
    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function tarunas(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cohort_user')
            ->withPivot(['enrolled_at', 'status'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<TrainingSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(TrainingSchedule::class);
    }

    /**
     * @return HasMany<CourseGrade, $this>
     */
    public function courseGrades(): HasMany
    {
        return $this->hasMany(CourseGrade::class);
    }

    /**
     * @return HasMany<PracticeSubmission, $this>
     */
    public function practiceSubmissions(): HasMany
    {
        return $this->hasMany(PracticeSubmission::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * @return HasMany<FinalExamAttempt, $this>
     */
    public function finalExamAttempts(): HasMany
    {
        return $this->hasMany(FinalExamAttempt::class);
    }

    /**
     * @return HasMany<CohortAnnouncement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(CohortAnnouncement::class)->orderByDesc('published_at');
    }

    /**
     * @return HasMany<SessionAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    /**
     * @return HasMany<TarunaDocumentChecklist, $this>
     */
    public function documentChecklists(): HasMany
    {
        return $this->hasMany(TarunaDocumentChecklist::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'status' => CohortStatus::class,
        ];
    }
}
