<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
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

final class RekapNilaiPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & Kurikulum DKP';

    protected static ?string $navigationLabel = 'Rekap Nilai & Evaluasi';

    protected static ?string $title = 'Rekapitulasi Nilai & Evaluasi Taruna';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make('Formula Pembobotan Nilai Kelautan LENTERA')
                    ->description('Nilai Akhir dihitung berdasarkan konfigurasi bobot (Teori & Kuis, Praktik Mandiri, Ujian Akhir) dan batas kelulusan (passing grade) pada masing-masing Mata Pelajaran.')
                    ->info(),
                EmbeddedTable::make(),
            ]);
    }

    public function table(Table $table): Table
    {
        $defaultCohort = Cohort::query()->orderByDesc('id')->first();
        $defaultCourseId = $defaultCohort !== null
            ? Course::query()
                ->where('training_program_id', $defaultCohort->training_program_id)
                ->orderBy('code')
                ->value('id')
            : null;

        return $table
            ->query(fn (): Builder => CourseGrade::query()->with(['taruna', 'cohort.trainingProgram', 'course']))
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
                                ->options(fn (): array => Cohort::query()
                                    ->with('trainingProgram')
                                    ->orderByDesc('id')
                                    ->get()
                                    ->mapWithKeys(fn (Cohort $cohort): array => [
                                        $cohort->id => '['.($cohort->trainingProgram->code ?? '-')."] {$cohort->name}",
                                    ])
                                    ->all())
                                ->default($defaultCohort?->id)
                                ->searchable()
                                ->preload()
                                ->placeholder('-- Semua Angkatan Diklat --')
                                ->live()
                                ->afterStateUpdated(function (Set $set, mixed $state): void {
                                    if (blank($state)) {
                                        $set('course_id', null);

                                        return;
                                    }

                                    $cohort = Cohort::query()->find((int) $state);
                                    $firstCourseId = $cohort !== null
                                        ? Course::query()
                                            ->where('training_program_id', $cohort->training_program_id)
                                            ->orderBy('code')
                                            ->value('id')
                                        : null;

                                    $set('course_id', $firstCourseId);
                                }),

                            Select::make('course_id')
                                ->label('Pilih Mata Pelajaran (Course)')
                                ->options(function (Get $get): array {
                                    $cohortId = $get('cohort_id');
                                    $cohort = filled($cohortId) ? Cohort::query()->find((int) $cohortId) : null;

                                    return Course::query()
                                        ->when(
                                            $cohort !== null,
                                            fn (Builder $query): Builder => $query->where('training_program_id', $cohort->training_program_id)
                                        )
                                        ->orderBy('code')
                                        ->get()
                                        ->mapWithKeys(fn (Course $course): array => [
                                            $course->id => "[{$course->code}] {$course->title}",
                                        ])
                                        ->all();
                                })
                                ->default($defaultCourseId)
                                ->searchable()
                                ->preload()
                                ->placeholder('-- Semua Mata Pelajaran --'),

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
            ->emptyStateDescription('Belum ada data nilai yang terhitung untuk filter angkatan dan mata pelajaran ini.');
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

                    $filePath = $service->exportCourseGrades($cohortId, $courseId);

                    Notification::make()
                        ->title('Ekspor Berhasil')
                        ->body('File rekapitulasi nilai DKP telah berhasil diunduh.')
                        ->success()
                        ->send();

                    return response()->download($filePath, 'Rekap_Nilai_DKP_LENTERA_'.now('Asia/Makassar')->format('Ymd_His').'.xlsx', [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ])->deleteFileAfterSend(true);
                }),
            Action::make('print_cohort_sheet')
                ->label('Cetak Rekap Kolektif A4')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->visible(fn (): bool => \App\Models\SystemSetting::isFeatureEnabled('export_rekap_nilai_peserta'))
                ->action(function (): void {
                    $filterData = $this->getTableFilterState('akademik') ?? [];
                    $cohortId = filled($filterData['cohort_id'] ?? null) ? (int) $filterData['cohort_id'] : null;

                    if ($cohortId === null) {
                        Notification::make()
                            ->title('Pilih Angkatan Diklat Terlebih Dahulu')
                            ->body('Silakan pilih salah satu Angkatan Diklat pada filter pencarian di atas untuk mencetak lembar rekap nilai kolektif.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->redirect(route('report.cohort.grades.print', ['cohort' => $cohortId]));
                }),
        ];
    }
}
