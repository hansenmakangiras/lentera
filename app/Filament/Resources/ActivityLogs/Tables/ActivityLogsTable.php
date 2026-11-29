<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu Kejadian (WITA)')
                    ->dateTime('d M Y H:i:s', 'Asia/Makassar')
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label('Pengguna / Pelaku')
                    ->placeholder('Sistem / Otomatis')
                    ->searchable(),
                TextColumn::make('event')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'primary',
                        'updated', 'reschedule_jadwal' => 'warning',
                        'deleted' => 'danger',
                        'override_unlock' => 'success',
                        'import' => 'info',
                        'penilaian', 'koreksi_esai', 'penilaian_ujian' => 'success',
                        'pengaturan_sistem' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('subject_type')
                    ->label('Subjek')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-'),
                TextColumn::make('subject_id')
                    ->label('ID Subjek'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('event')
                    ->label('Jenis Aksi')
                    ->options([
                        'created' => 'Created (Dibuat)',
                        'updated' => 'Updated (Diperbarui)',
                        'deleted' => 'Deleted (Dihapus)',
                        'override_unlock' => 'Override Unlock (Buka Paksa)',
                        'import' => 'Import (Impor Kalender)',
                        'penilaian' => 'Penilaian Praktik',
                        'koreksi_esai' => 'Koreksi Esai Kuis',
                        'penilaian_ujian' => 'Penilaian Ujian Akhir',
                        'pengaturan_sistem' => 'Pengaturan Sistem',
                        'reschedule_jadwal' => 'Reschedule Kalender Diklat',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
