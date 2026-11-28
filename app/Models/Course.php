<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $jp
 * @property string $passing_grade
 * @property int $bobot_teori_kuis
 * @property int $bobot_praktik
 * @property int $bobot_ujian_akhir
 */
final class Course extends Model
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
    public function lecturers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_lecturer')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Topic, $this>
     */
    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('sort_order');
    }

    /**
     * @return HasManyThrough<SubTopic, Topic, $this>
     */
    public function subTopics(): HasManyThrough
    {
        return $this->hasManyThrough(SubTopic::class, Topic::class);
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
     * @return HasOne<FinalExam, $this>
     */
    public function finalExam(): HasOne
    {
        return $this->hasOne(FinalExam::class);
    }

    /**
     * @return HasMany<CourseGrade, $this>
     */
    public function courseGrades(): HasMany
    {
        return $this->hasMany(CourseGrade::class);
    }

    /**
     * @return Collection<int, SubTopic>
     */
    public function getOrderedSubTopics(): Collection
    {
        return SubTopic::query()
            ->select('sub_topics.*')
            ->join('topics', 'topics.id', '=', 'sub_topics.topic_id')
            ->where('topics.course_id', $this->id)
            ->orderBy('topics.sort_order')
            ->orderBy('sub_topics.sort_order')
            ->with('topic')
            ->get();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jp' => 'integer',
            'passing_grade' => 'decimal:2',
            'bobot_teori_kuis' => 'integer',
            'bobot_praktik' => 'integer',
            'bobot_ujian_akhir' => 'integer',
        ];
    }
}
