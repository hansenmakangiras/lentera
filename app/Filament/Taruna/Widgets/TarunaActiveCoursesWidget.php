<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Widgets;

use App\Enums\CohortStatus;
use App\Filament\Taruna\Pages\CourseLearningPage;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

final class TarunaActiveCoursesWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $taruna = auth()->user();
        $activeCohort = null;

        if ($taruna instanceof User) {
            $activeCohort = $taruna->enrolledCohorts()
                ->with('trainingProgram')
                ->wherePivotIn('status', ['aktif', 'active'])
                ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
                ->orderByDesc('cohort_user.id')
                ->first();
        }

        return $table
            ->heading('Mata Diklat & Progres Modul Interaktif')
            ->description('Silabus mata diklat STCW angkatan Anda di Poltekpel Barombong beserta status evaluasi kelulusan')
            ->query(function () use ($activeCohort): Builder {
                if (! $activeCohort instanceof Cohort) {
                    return Course::query()->whereRaw('1 = 0');
                }

                return Course::query()
                    ->where('training_program_id', $activeCohort->training_program_id)
                    ->with(['trainingProgram', 'topics'])
                    ->withCount('topics')
                    ->orderBy('code');
            })
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable(),

                TextColumn::make('title')
                    ->label('Nama Mata Pelajaran')
                    ->description(fn (Course $record): ?string => $record->trainingProgram?->name)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('topics_count')
                    ->label('Silabus')
                    ->formatStateUsing(fn (int $state): string => "{$state} Bab Topik")
                    ->badge()
                    ->color('gray'),

                TextColumn::make('passing_grade')
                    ->label('Passing Grade')
                    ->formatStateUsing(fn (mixed $state): string => number_format((float) $state, 2))
                    ->extraAttributes(['class' => 'tabular-nums']),

                TextColumn::make('grade_status')
                    ->label('Status Kelulusan')
                    ->badge()
                    ->state(function (Course $record) use ($taruna, $activeCohort): string {
                        if (! $taruna instanceof User || ! $activeCohort instanceof Cohort) {
                            return 'Belum Ditempuh';
                        }

                        $grade = CourseGrade::query()
                            ->where('user_id', $taruna->id)
                            ->where('cohort_id', $activeCohort->id)
                            ->where('course_id', $record->id)
                            ->first();

                        if ($grade === null) {
                            return 'Sedang Berjalan';
                        }

                        $score = number_format((float) $grade->final_score, 1);

                        return $grade->is_passed
                            ? "LULUS ({$score})"
                            : "BELUM LULUS ({$score})";
                    })
                    ->color(function (string $state): string {
                        if (str_starts_with($state, 'LULUS')) {
                            return 'success';
                        }

                        if (str_starts_with($state, 'BELUM LULUS')) {
                            return 'danger';
                        }

                        return 'info';
                    }),
            ])
            ->actions([
                Action::make('study_course')
                    ->label('Buka Ruang Belajar')
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->color('primary')
                    ->url(function (Course $record) use ($activeCohort): ?string {
                        if (! $activeCohort instanceof Cohort) {
                            return null;
                        }

                        return CourseLearningPage::getUrl(
                            parameters: [
                                'selectedCohortId' => $activeCohort->id,
                                'selectedCourseId' => $record->id,
                            ],
                            panel: 'taruna',
                        );
                    }),
            ])
            ->emptyStateHeading('Belum Ada Mata Diklat Terdaftar')
            ->emptyStateDescription('Akun Anda belum terdaftar dalam angkatan diklat aktif atau mata pelajaran belum dikonfigurasi.');
    }
}
