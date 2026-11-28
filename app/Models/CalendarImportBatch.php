<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $total_rows
 * @property int $valid_rows
 * @property int $filtered_revalidasi_rows
 * @property int $conflict_rows
 * @property int $error_rows
 * @property CarbonInterface|null $confirmed_at
 */
final class CalendarImportBatch extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<CalendarImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(CalendarImportRow::class, 'batch_id')->orderBy('row_number');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'filtered_revalidasi_rows' => 'integer',
            'conflict_rows' => 'integer',
            'error_rows' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }
}
