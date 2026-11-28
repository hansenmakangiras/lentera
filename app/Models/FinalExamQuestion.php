<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property QuestionType $question_type
 * @property array<string, mixed>|null $options
 * @property string $max_score
 * @property int $sort_order
 */
final class FinalExamQuestion extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<FinalExam, $this>
     */
    public function finalExam(): BelongsTo
    {
        return $this->belongsTo(FinalExam::class);
    }

    /**
     * @return HasMany<FinalExamAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(FinalExamAnswer::class);
    }

    public function getPromptAttribute(): string
    {
        return (string) ($this->question_text ?? '');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question_type' => QuestionType::class,
            'options' => 'array',
            'max_score' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }
}
