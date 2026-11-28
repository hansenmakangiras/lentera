<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Pages;

use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\User;
use App\Services\GradeExportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

final class DosenRekapNilaiPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Penilaian & Evaluasi';

    protected static ?string $navigationLabel = 'Rekap Nilai Taruna';

    protected static ?string $title = 'Rekapitulasi Nilai & Evaluasi Mata Pelajaran Diampu';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasAnyRole([UserRole::Dosen->value, UserRole::Superadmin->value]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make('Rekapitulasi Nilai Taruna Mata Pelajaran Diampu')
                    ->description('Menampilkan nilai Teori & Kuis, Praktik Mandiri, Ujian Akhir, dan Nilai Akhir Taruna sesuai bobot pembobotan mata pelajaran yang Anda ampu.')
                    ->info(),
                EmbeddedTable::make(),
            ]);
    }

    public function table(Table $table): Table
    {
        $allowedCourseIds = $this->getAllowedCourseIds();

        return $table
            ->query(function () use ($allowedCourseIds): Builder {
                $query = CourseGrade::query()->with(['taruna', 'cohort.trainingProgram', 'course']);

                if ($allowedCourseIds !== null) {
                    $query->whereIn('course_id', $allowedCourseIds === [] ? [0] : $allowedCourseIds);
                }

                return $query;
            })
            ->columns([
                TextColumn::make('taruna.identity_number')
                    ->label('NIT / NRP')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('taruna.name')
                    ->label('Nama Taruna / Catar(i)')
                    ->description(fn (CourseGrade $record): ?string => $record->taruna?->email)
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('cohort.name')
                    ->label('Angkatan')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('course.title')
                    ->label('Mata Pelajaran')
                    ->formatStateUsing(fn (CourseGrade $record): string => '['.($record->course->code ?? '-').'] '.($record->course->title ?? '-'))
                    ->wrap()
                    ->searchable(),
                TextColumn::make('teori_kuis_score')
                    ->label('Teori & Kuis')
                    ->numeric(decimalPlaces: 1)
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('praktik_score')
                    ->label('Praktik')
                    ->numeric(decimalPlaces: 1)
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('ujian_akhir_score')
                    ->label('Ujian Akhir')
                    ->numeric(decimalPlaces: 1)
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('final_score')
                    ->label('Nilai Akhir')
                    ->numeric(decimalPlaces: 2)
                    ->weight('bold')
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('is_passed')
                    ->label('Status Kelulusan')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'LULUS' : 'TIDAK LULUS')
                    ->alignCenter(),
                TextColumn::make('calculated_at')
                    ->label('Waktu Hitung (WITA)')
                    ->dateTime('d/m/Y H:i', 'Asia/Makassar')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->defaultSort('final_score', 'desc')
            ->deferFilters(false)
            ->filters([
                Filter::make('akademik')
                    ->form([
                        Grid::make([
                            'default' => 1,
                            'md' => 3,
                        ])->schema([
                            Select::make('cohort_id')
                                ->label('Pilih Angkatan Diklat (Cohort)')
                                ->options(function () use ($allowedCourseIds): array {
                                    $programIds = Course::query()
                                        ->when($allowedCourseIds !== null, fn (Builder $q) => $q->whereIn('id', $allowedCourseIds === [] ? [0] : $allowedCourseIds))
                                        ->pluck('training_program_id')
                                        ->unique();

                                    return Cohort::query()
                                        ->with('trainingProgram')
                                        ->whereIn('training_program_id', $programIds)
                                        ->orderByDesc('id')
                                        ->get()
                                        ->mapWithKeys(fn (Cohort $cohort): array => [
                                            $cohort->id => '['.($cohort->trainingProgram->code ?? '-')."] {$cohort->name}",
                                        ])
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->placeholder('-- Semua Angkatan Diklat --')
                                ->live()
                                ->afterStateUpdated(fn (Set $set): mixed => $set('course_id', null)),

                            Select::make('course_id')
                                ->label('Pilih Mata Pelajaran Diampu')
                                ->options(function (Get $get) use ($allowedCourseIds): array {
                                    $cohortId = $get('cohort_id');
                                    $cohort = filled($cohortId) ? Cohort::query()->find((int) $cohortId) : null;

                                    return Course::query()
                                        ->when($allowedCourseIds !== null, fn (Builder $q) => $q->whereIn('id', $allowedCourseIds === [] ? [0] : $allowedCourseIds))
                                        ->when($cohort !== null, fn (Builder $q) => $q->where('training_program_id', $cohort->training_program_id))
                                        ->orderBy('code')
                                        ->get()
                                        ->mapWithKeys(fn (Course $course): array => [
                                            $course->id => "[{$course->code}] {$course->title}",
                                        ])
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->placeholder('-- Semua Mata Pelajaran Diampu --'),

                            Select::make('is_passed')
                                ->label('Status Kelulusan')
                                ->options([
                                    '1' => 'LULUS',
                                    '0' => 'TIDAK LULUS',
                                ])
                                ->placeholder('-- Semua Status --'),
                        ]),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            filled($data['cohort_id'] ?? null),
                            fn (Builder $query): Builder => $query->where('cohort_id', (int) $data['cohort_id'])
                        )
                        ->when(
                            filled($data['course_id'] ?? null),
                            fn (Builder $query): Builder => $query->where('course_id', (int) $data['course_id'])
                        )
                        ->when(
                            isset($data['is_passed']) && $data['is_passed'] !== '',
                            fn (Builder $query): Builder => $query->where('is_passed', (bool) $data['is_passed'])
                        ))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['cohort_id'] ?? null)) {
                            $cohort = Cohort::query()->with('trainingProgram')->find((int) $data['cohort_id']);
                            if ($cohort !== null) {
                                $indicators[] = Indicator::make('Angkatan: ['.($cohort->trainingProgram->code ?? '-')."] {$cohort->name}")
                                    ->removeField('cohort_id');
                            }
                        }

                        if (filled($data['course_id'] ?? null)) {
                            $course = Course::query()->find((int) $data['course_id']);
                            if ($course !== null) {
                                $indicators[] = Indicator::make("Mata Pelajaran: [{$course->code}] {$course->title}")
                                    ->removeField('course_id');
                            }
                        }

                        if (isset($data['is_passed']) && $data['is_passed'] !== '') {
                            $label = (bool) $data['is_passed'] ? 'LULUS' : 'TIDAK LULUS';
                            $indicators[] = Indicator::make("Status: {$label}")
                                ->removeField('is_passed');
                        }

                        return $indicators;
                    })
                    ->columnSpanFull(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->filtersFormSchema(fn (array $filters): array => [
                Section::make()
                    ->schema([
                        $filters['akademik'],
                    ])
                    ->columnSpanFull(),
            ])
            ->emptyStateHeading('Belum Ada Data Rekap Nilai')
            ->emptyStateDescription('Belum ada data nilai taruna untuk mata pelajaran yang Anda ampu.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Ekspor Excel (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (GradeExportService $service): BinaryFileResponse {
                    $filterData = $this->getTableFilterState('akademik') ?? [];
                    $cohortId = filled($filterData['cohort_id'] ?? null) ? (int) $filterData['cohort_id'] : null;
                    $courseId = filled($filterData['course_id'] ?? null) ? (int) $filterData['course_id'] : null;
                    $allowedCourseIds = $this->getAllowedCourseIds();

                    if ($allowedCourseIds !== null && $allowedCourseIds === []) {
                        $allowedCourseIds = [0];
                    }

                    $filePath = $service->exportCourseGrades($cohortId, $courseId, $allowedCourseIds);

                    Notification::make()
                        ->title('Ekspor Berhasil')
                        ->body('File rekapitulasi nilai mata pelajaran diampu berhasil diunduh.')
                        ->success()
                        ->send();

                    return response()->download($filePath, 'Rekap_Nilai_Dosen_LENTERA_'.now('Asia/Makassar')->format('Ymd_His').'.xlsx', [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ])->deleteFileAfterSend(true);
                }),
        ];
    }

    /**
     * @return list<int>|null
     */
    private function getAllowedCourseIds(): ?array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        if ($user->hasRole(UserRole::Superadmin->value)) {
            return null;
        }

        return $user->taughtCourses()
            ->pluck('courses.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
