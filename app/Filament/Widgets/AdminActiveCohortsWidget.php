<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\CohortStatus;
use App\Filament\Admin\Pages\RekapNilaiPage;
use App\Models\Cohort;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

final class AdminActiveCohortsWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Angkatan Diklat Berjalan (Active Cohorts)')
            ->description('Daftar angkatan diklat yang saat ini sedang aktif berlangsung')
            ->query(
                Cohort::query()
                    ->with(['trainingProgram', 'tarunas'])
                    ->where('status', CohortStatus::Berjalan)
                    ->orderBy('tanggal_mulai', 'desc')
            )
            ->columns([
                TextColumn::make('trainingProgram.code')
                    ->label('Program STCW')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nama Angkatan')
                    ->description(fn (Cohort $record): string => "Kode: {$record->code}")
                    ->searchable()
                    ->wrap(),

                TextColumn::make('tanggal_mulai')
                    ->label('Periode Pelaksanaan')
                    ->formatStateUsing(fn (Cohort $record): string => $record->tanggal_mulai->format('d/m/Y').' s/d '.$record->tanggal_selesai->format('d/m/Y'))
                    ->icon(Heroicon::OutlinedCalendar)
                    ->sortable(),

                TextColumn::make('tarunas_count')
                    ->label('Jumlah Taruna')
                    ->counts('tarunas')
                    ->badge()
                    ->color('info')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
            ])
            ->actions([
                Action::make('rekapNilai')
                    ->label('Rekap Nilai')
                    ->icon(Heroicon::OutlinedDocumentChartBar)
                    ->color('primary')
                    ->url(fn (Cohort $record): string => RekapNilaiPage::getUrl(['tableFilters' => ['cohort_id' => ['value' => $record->id]]], panel: 'admin')),
            ])
            ->emptyStateHeading('Belum Ada Angkatan Aktif')
            ->emptyStateDescription('Saat ini tidak ada angkatan diklat dengan status Berjalan.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5);
    }
}
