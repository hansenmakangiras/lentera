<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property bool|null $is_correct
 * @property string|null $score
 */
final class FinalExamAnswer extends Model
{
    /**
     * @return BelongsTo<FinalExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(FinalExamAttempt::class, 'final_exam_attempt_id');
    }

    /**
     * @return BelongsTo<FinalExamQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(FinalExamQuestion::class, 'final_exam_question_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'score' => 'decimal:2',
        ];
    }
}
