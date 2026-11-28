<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingSchedules\Tables;

use App\Enums\SessionType;
use App\Models\TrainingSchedule;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class TrainingSchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cohort.name')
                    ->label('Angkatan')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('session_type')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Materi / Aktivitas')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('facility.name')
                    ->label('Fasilitas')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('dosen.name')
                    ->label('Dosen')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('waktu_mulai')
                    ->label('Waktu Mulai (WITA)')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Makassar')
                    ->sortable(),
                TextColumn::make('waktu_selesai')
                    ->label('Selesai (WITA)')
                    ->dateTime('H:i')
                    ->timezone('Asia/Makassar')
                    ->sortable(),
                TextColumn::make('unlock_at')
                    ->label('Unlock At')
                    ->dateTime('d M H:i')
                    ->timezone('Asia/Makassar')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                IconColumn::make('is_override_unlocked')
                    ->label('Override')
                    ->boolean()
                    ->toggleable(),
            ])
            ->defaultSort('waktu_mulai', 'asc')
            ->filters([
                SelectFilter::make('cohort_id')
                    ->label('Angkatan')
                    ->relationship('cohort', 'name'),
                SelectFilter::make('session_type')
                    ->label('Jenis Sesi')
                    ->options(SessionType::class),
                SelectFilter::make('facility_id')
                    ->label('Fasilitas')
                    ->relationship('facility', 'name'),
            ])
            ->recordActions([
                Action::make('overrideUnlock')
                    ->label('Override Unlock')
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->color('warning')
                    ->visible(fn (TrainingSchedule $record): bool => ! $record->is_override_unlocked)
                    ->schema([
                        TextInput::make('reason')
                            ->label('Alasan Override Pembukaan Materi')
                            ->required()
                            ->placeholder('contoh: Instruksi instruktur untuk percepatan praktikum'),
                    ])
                    ->action(function (TrainingSchedule $record, array $data): void {
                        $actor = auth()->user();
                        $record->forceFill([
                            'is_override_unlocked' => true,
                            'override_reason' => $data['reason'],
                            'override_by' => $actor?->id,
                            'override_at' => CarbonImmutable::now('Asia/Makassar'),
                        ])->save();

                        activity('override_unlock')
                            ->causedBy($actor)
                            ->performedOn($record)
                            ->withProperties(['reason' => $data['reason']])
                            ->log("Override unlock jadwal {$record->title} oleh {$actor?->name}: {$data['reason']}");

                        Notification::make()
                            ->title('Jadwal Berhasil Di-override Terbuka')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
