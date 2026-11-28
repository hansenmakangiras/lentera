<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs\Schemas;

use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

final class ActivityLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Rincian Log Aktivitas')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('created_at')
                                ->label('Waktu Kejadian')
                                ->state(fn (Activity $record): string => CarbonImmutable::parse($record->created_at)->setTimezone('Asia/Makassar')->format('d F Y H:i:s').' WITA'),
                            TextEntry::make('causer.name')
                                ->label('Pengguna / Pelaku')
                                ->state(fn (Activity $record): string => $record->causer instanceof User ? $record->causer->name : 'Sistem Otomatis'),
                            TextEntry::make('event')
                                ->label('Jenis Aksi')
                                ->state(fn (Activity $record): string => (string) $record->event),
                            TextEntry::make('description')
                                ->label('Deskripsi Perubahan')
                                ->state(fn (Activity $record): string => (string) $record->description),
                            TextEntry::make('subject_type')
                                ->label('Subjek Model')
                                ->state(fn (Activity $record): string => (string) $record->subject_type),
                            TextEntry::make('subject_id')
                                ->label('ID Subjek')
                                ->state(fn (Activity $record): string => (string) $record->subject_id),
                        ]),
                    ]),
            ]);
    }
}
