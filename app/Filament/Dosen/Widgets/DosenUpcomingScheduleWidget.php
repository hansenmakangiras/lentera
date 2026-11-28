<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Widgets;

use App\Models\TrainingSchedule;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

final class DosenUpcomingScheduleWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $userId = auth()->id() ?? 0;
        $nowWita = CarbonImmutable::now('Asia/Makassar');

        return $table
            ->heading('Jadwal Mengajar & Sesi Simulator Mendatang')
            ->description('Daftar sesi perkuliahan teori, praktikum simulator, dan evaluasi Anda')
            ->query(
                TrainingSchedule::query()
                    ->with(['cohort.trainingProgram', 'course', 'subTopic', 'facility'])
                    ->where('dosen_id', $userId)
                    ->where('waktu_selesai', '>=', $nowWita->subHours(2))
                    ->orderBy('waktu_mulai')
            )
            ->columns([
                TextColumn::make('waktu_mulai')
                    ->label('Tanggal & Waktu (WITA)')
                    ->formatStateUsing(function (TrainingSchedule $record): string {
                        $date = $record->waktu_mulai->timezone('Asia/Makassar')->format('d M Y');
                        $start = $record->waktu_mulai->timezone('Asia/Makassar')->format('H:i');
                        $end = $record->waktu_selesai->timezone('Asia/Makassar')->format('H:i');

                        return "{$date} ({$start} - {$end} WITA)";
                    })
                    ->icon(Heroicon::OutlinedClock)
                    ->sortable(),

                TextColumn::make('session_type')
                    ->label('Jenis Sesi')
                    ->badge()
                    ->sortable(),

                TextColumn::make('cohort.name')
                    ->label('Angkatan Diklat')
                    ->description(fn (TrainingSchedule $record): ?string => $record->cohort?->trainingProgram?->name)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('course.title')
                    ->label('Mata Pelajaran & Sub-Topik')
                    ->description(fn (TrainingSchedule $record): ?string => $record->subTopic?->title)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('facility.name')
                    ->label('Fasilitas / Lab Simulator')
                    ->badge()
                    ->color('info')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->default('Ruang Teori Standar'),
            ])
            ->emptyStateHeading('Belum Ada Jadwal Sesi Mendatang')
            ->emptyStateDescription('Tidak ada sesi mengajar atau jadwal simulator terdekat yang ditugaskan kepada Anda.')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5);
    }
}
