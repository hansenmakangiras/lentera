<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $row_number
 * @property int|null $training_program_id
 * @property int|null $dosen_id
 * @property int|null $facility_id
 * @property array<int, array<string, mixed>>|null $generated_schedules
 */
final class CalendarImportRow extends Model
{
    /**
     * @return BelongsTo<CalendarImportBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CalendarImportBatch::class, 'batch_id');
    }

    /**
     * @return BelongsTo<TrainingProgram, $this>
     */
    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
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
     * @return list<string>
     */
    public function getMessagesAttribute(): array
    {
        return $this->status_message ? explode(' | ', $this->status_message) : [];
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    public function getSchedulesPayloadAttribute(): ?array
    {
        return $this->generated_schedules;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'generated_schedules' => 'array',
        ];
    }
}
