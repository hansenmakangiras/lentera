<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Widgets;

use App\Filament\Dosen\Resources\PracticeGradings\Pages\ListPracticeGradings;
use App\Filament\Dosen\Resources\PracticeGradings\PracticeGradingResource;
use App\Models\PracticeSubmission;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

final class DosenPendingGradingsWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Antrean Penilaian Laporan Praktik Taruna')
            ->description('Laporan praktik mandiri & simulator yang menunggu penilaian Dosen Pengampu')
            ->query(
                PracticeGradingResource::getEloquentQuery()
                    ->whereNull('is_passed')
                    ->orderBy('submitted_at', 'asc')
            )
            ->columns([
                TextColumn::make('taruna.name')
                    ->label('Nama Taruna')
                    ->description(fn (PracticeSubmission $record): string => 'NIT: '.($record->taruna->identity_number ?? '-'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('cohort.name')
                    ->label('Angkatan Diklat')
                    ->badge()
                    ->color('primary')
                    ->wrap(),

                TextColumn::make('subTopic.title')
                    ->label('Materi / Sub-Topik Praktik')
                    ->description(fn (PracticeSubmission $record): ?string => $record->subTopic?->topic?->course?->title)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('submitted_at')
                    ->label('Waktu Pengumpulan')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Makassar')
                    ->icon(Heroicon::OutlinedClock)
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (): string => 'Menunggu Penilaian')
                    ->badge()
                    ->color('warning'),
            ])
            ->actions([
                Action::make('bukaPenilaian')
                    ->label('Buka Penilaian')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->url(fn (): string => ListPracticeGradings::getUrl(panel: 'dosen')),
            ])
            ->emptyStateHeading('Semua Praktik Telah Dinilai')
            ->emptyStateDescription('Tidak ada laporan praktik yang menunggu evaluasi saat ini. Luar biasa!')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5);
    }
}
