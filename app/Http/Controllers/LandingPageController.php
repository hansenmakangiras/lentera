<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CohortStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\LandingPageSetting;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class LandingPageController extends Controller
{
    public function __invoke(): View
    {
        $settings = LandingPageSetting::current();

        $programs = TrainingProgram::query()
            ->where('is_active', true)
            ->withCount([
                'courses',
                'cohorts as active_cohorts_count' => fn (Builder $query): Builder => $query->whereIn(
                    'status',
                    [CohortStatus::Berjalan, CohortStatus::Terjadwal]
                ),
            ])
            ->orderBy('code')
            ->get();

        $categories = $programs
            ->pluck('category')
            ->filter()
            ->unique()
            ->values();

        $activeCohorts = Cohort::query()
            ->with('trainingProgram')
            ->withCount('tarunas')
            ->whereIn('status', [CohortStatus::Berjalan, CohortStatus::Terjadwal])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CohortStatus::Berjalan->value])
            ->orderBy('tanggal_mulai')
            ->take(3)
            ->get();

        $nowMakassar = now('Asia/Makassar');

        /** @var \Illuminate\Support\Collection<int, TrainingSchedule> $upcomingSchedules */
        $upcomingSchedules = collect(SessionType::cases())
            ->flatMap(function (SessionType $type) use ($nowMakassar): Collection {
                $hasUpcomingForType = TrainingSchedule::query()
                    ->where('session_type', $type)
                    ->where('waktu_selesai', '>=', $nowMakassar)
                    ->exists();

                return TrainingSchedule::query()
                    ->with(['cohort.trainingProgram', 'course', 'subTopic', 'facility', 'dosen'])
                    ->where('session_type', $type)
                    ->when(
                        $hasUpcomingForType,
                        fn (Builder $query): Builder => $query
                            ->where('waktu_selesai', '>=', $nowMakassar)
                            ->orderBy('waktu_mulai'),
                        fn (Builder $query): Builder => $query->orderByDesc('waktu_mulai')
                    )
                    ->take(6)
                    ->get();
            })
            ->sortBy('waktu_mulai')
            ->values();

        $stats = [
            'programs_count' => $programs->count(),
            'facilities_count' => Facility::query()->where('is_active', true)->count(),
            'active_cohorts_count' => Cohort::query()
                ->whereIn('status', [CohortStatus::Berjalan, CohortStatus::Terjadwal])
                ->count(),
            'courses_count' => Course::query()->count(),
            'schedules_count' => TrainingSchedule::query()->count(),
            'tarunas_count' => User::query()
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', UserRole::Taruna->value))
                ->count(),
        ];

        return view('welcome', [
            'settings' => $settings,
            'programs' => $programs,
            'categories' => $categories,
            'activeCohorts' => $activeCohorts,
            'upcomingSchedules' => $upcomingSchedules,
            'stats' => $stats,
        ]);
    }
}
