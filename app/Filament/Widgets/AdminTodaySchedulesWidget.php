<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\TrainingSchedule;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

final class AdminTodaySchedulesWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $todayWita = CarbonImmutable::now('Asia/Makassar')->toDateString();

        return $table
            ->heading('Sesi Kalender Diklat Hari Ini (WITA)')
            ->description('Jadwal perkuliahan teori, praktikum simulator, dan ujian hari ini')
            ->query(
                TrainingSchedule::query()
                    ->with(['cohort', 'course', 'subTopic', 'facility', 'dosen'])
                    ->whereDate('waktu_mulai', $todayWita)
                    ->orderBy('waktu_mulai')
            )
            ->columns([
                TextColumn::make('waktu_mulai')
                    ->label('Jam Sesi (WITA)')
                    ->formatStateUsing(function (TrainingSchedule $record): string {
                        $start = $record->waktu_mulai->timezone('Asia/Makassar')->format('H:i');
                        $end = $record->waktu_selesai->timezone('Asia/Makassar')->format('H:i');

                        return "{$start} - {$end} WITA";
                    })
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('session_type')
                    ->label('Jenis Sesi')
                    ->badge()
                    ->sortable(),

                TextColumn::make('cohort.name')
                    ->label('Angkatan Diklat')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('course.title')
                    ->label('Mata Pelajaran')
                    ->description(fn (TrainingSchedule $record): ?string => $record->subTopic?->title)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('facility.name')
                    ->label('Fasilitas / Lab')
                    ->badge()
                    ->color('gray')
                    ->default('-'),

                TextColumn::make('dosen.name')
                    ->label('Dosen / Instruktur')
                    ->icon(Heroicon::OutlinedUser)
                    ->default('-'),

                IconColumn::make('is_override_unlocked')
                    ->label('Manual Unlock')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedLockOpen)
                    ->falseIcon(Heroicon::OutlinedLockClosed)
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn (TrainingSchedule $record): string => $record->is_override_unlocked ? 'Akses materi dibuka manual' : 'Mengikuti jadwal otomatis'),
            ])
            ->emptyStateHeading('Tidak Ada Sesi Diklat Hari Ini')
            ->emptyStateDescription('Tidak ada jadwal kelas teori, praktikum simulator, atau ujian akhir yang terdaftar untuk hari ini.')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
