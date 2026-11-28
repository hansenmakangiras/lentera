<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Widgets;

use App\Enums\CohortStatus;
use App\Filament\Taruna\Pages\CourseLearningPage;
use App\Filament\Taruna\Pages\TarunaSchedulePage;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

final class TarunaNextScheduleWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Jadwal Sesi Pembelajaran & Simulator Terdekat (WITA)')
            ->description('Daftar sesi perkuliahan teori, praktikum simulator maritim, dan ujian untuk angkatan Anda di Poltekpel Barombong')
            ->headerActions([
                Action::make('view_all_schedules')
                    ->label('Lihat Seluruh Kalender Diklat')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color('primary')
                    ->url(TarunaSchedulePage::getUrl(panel: 'taruna')),
            ])
            ->query(function (): Builder {
                $taruna = auth()->user();

                if (! $taruna instanceof User) {
                    return TrainingSchedule::query()->whereRaw('1 = 0');
                }

                $cohortIds = $taruna->enrolledCohorts()
                    ->wherePivotIn('status', ['aktif', 'active'])
                    ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
                    ->pluck('cohorts.id');

                $nowWita = CarbonImmutable::now('Asia/Makassar');

                return TrainingSchedule::query()
                    ->with(['cohort.trainingProgram', 'course', 'subTopic', 'facility', 'dosen'])
                    ->whereIn('cohort_id', $cohortIds)
                    ->where('waktu_selesai', '>=', $nowWita->subHours(2))
                    ->orderBy('waktu_mulai');
            })
            ->columns([
                TextColumn::make('waktu_mulai')
                    ->label('Tanggal & Waktu (WITA)')
                    ->formatStateUsing(function (string $state, TrainingSchedule $record): string {
                        $start = CarbonImmutable::parse($record->waktu_mulai)->setTimezone('Asia/Makassar');
                        $end = CarbonImmutable::parse($record->waktu_selesai)->setTimezone('Asia/Makassar');

                        return $start->translatedFormat('l, d M Y').' • '.$start->format('H:i').' - '.$end->format('H:i').' WITA';
                    })
                    ->icon(Heroicon::OutlinedClock)
                    ->wrap(),

                TextColumn::make('session_type')
                    ->label('Jenis Sesi')
                    ->badge(),

                TextColumn::make('course.title')
                    ->label('Mata Diklat & Sub-Topik')
                    ->description(fn (TrainingSchedule $record): ?string => $record->subTopic?->title)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('facility.name')
                    ->label('Fasilitas / Lab')
                    ->description(fn (TrainingSchedule $record): ?string => $record->facility?->location)
                    ->default('Ruang Kelas Teori'),

                TextColumn::make('dosen.name')
                    ->label('Dosen Pengampu')
                    ->default('-'),

                TextColumn::make('unlock_status')
                    ->label('Status Akses')
                    ->badge()
                    ->state(function (TrainingSchedule $record): string {
                        $nowWita = CarbonImmutable::now('Asia/Makassar');
                        $isUnlocked = $record->is_override_unlocked
                            || ($record->unlock_at !== null && $nowWita->gte($record->unlock_at));

                        if ($isUnlocked) {
                            return 'Modul Terbuka';
                        }

                        if ($record->unlock_at !== null) {
                            $unlockWita = CarbonImmutable::parse($record->unlock_at)->setTimezone('Asia/Makassar');

                            return 'Terkunci s/d '.$unlockWita->format('d M H:i');
                        }

                        return 'Belum Dibuka';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Modul Terbuka' => 'success',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Action::make('open_learning_module')
                    ->label('Buka Ruang Belajar')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->color('primary')
                    ->url(fn (TrainingSchedule $record): string => CourseLearningPage::getUrl(
                        parameters: [
                            'selectedCohortId' => $record->cohort_id,
                            'selectedCourseId' => $record->course_id,
                        ],
                        panel: 'taruna',
                    )),
            ])
            ->emptyStateHeading('Belum Ada Sesi Diklat Mendatang')
            ->emptyStateDescription('Semua sesi pembelajaran telah selesai atau belum ada jadwal baru yang diterbitkan.');
    }
}
