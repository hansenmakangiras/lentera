<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Widgets;

use App\Enums\CohortStatus;
use App\Models\CohortAnnouncement;
use App\Models\SystemSetting;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property-read Collection<int, CohortAnnouncement> $announcements
 */
final class TarunaCohortAnnouncementWidget extends Widget
{
    protected static ?int $sort = 0;

    protected string $view = 'filament.taruna.widgets.cohort-announcement-widget';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (! SystemSetting::isFeatureEnabled('pengumuman_angkatan')) {
            return false;
        }

        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return false;
        }

        $cohortIds = $taruna->enrolledCohorts()
            ->wherePivotIn('status', ['aktif', 'active'])
            ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
            ->pluck('cohorts.id');

        return CohortAnnouncement::query()
            ->active()
            ->whereIn('cohort_id', $cohortIds)
            ->exists();
    }

    /**
     * @return Collection<int, CohortAnnouncement>
     */
    public function getAnnouncementsProperty(): Collection
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return new Collection;
        }

        $cohortIds = $taruna->enrolledCohorts()
            ->wherePivotIn('status', ['aktif', 'active'])
            ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
            ->pluck('cohorts.id');

        return CohortAnnouncement::query()
            ->with(['cohort', 'author'])
            ->active()
            ->whereIn('cohort_id', $cohortIds)
            ->orderByRaw("CASE priority WHEN 'mendesak' THEN 1 WHEN 'penting' THEN 2 ELSE 3 END")
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'announcements' => $this->getAnnouncementsProperty(),
        ];
    }
}
