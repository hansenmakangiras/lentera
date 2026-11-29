<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SessionType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property SessionType $session_type
 * @property CarbonInterface $waktu_mulai
 * @property CarbonInterface $waktu_selesai
 * @property CarbonInterface|null $unlock_at
 * @property bool $is_override_unlocked
 * @property CarbonInterface|null $override_at
 */
final class TrainingSchedule extends Model
{
    use HasFactory;
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('kalender_diklat')
            ->logOnly([
                'cohort_id',
                'course_id',
                'topic_id',
                'sub_topic_id',
                'dosen_id',
                'facility_id',
                'session_type',
                'waktu_mulai',
                'waktu_selesai',
                'unlock_at',
                'is_override_unlocked',
                'override_reason',
                'override_by',
                'override_at',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Jadwal Kalender Diklat ditambahkan',
                'updated' => 'Jadwal Kalender Diklat / Override Unlock diperbarui',
                'deleted' => 'Jadwal Kalender Diklat dihapus',
                default => "Jadwal Kalender Diklat ({$eventName})",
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
     * @return BelongsTo<Topic, $this>
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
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
    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function overrideByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'override_by');
    }

    /**
     * @return HasMany<SessionAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class, 'training_schedule_id');
    }

    public function getStartTimeAttribute(): mixed
    {
        return $this->waktu_mulai;
    }

    public function getEndTimeAttribute(): mixed
    {
        return $this->waktu_selesai;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_type' => SessionType::class,
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'unlock_at' => 'datetime',
            'is_override_unlocked' => 'boolean',
            'override_at' => 'datetime',
        ];
    }
}
