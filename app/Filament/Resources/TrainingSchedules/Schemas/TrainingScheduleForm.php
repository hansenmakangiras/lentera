<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingSchedules\Schemas;

use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\SubTopic;
use App\Models\Topic;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class TrainingScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Sesi Kalender Diklat DKP')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('cohort_id')
                        ->label('Angkatan (Cohort)')
                        ->relationship('cohort', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('course_id')
                        ->label('Mata Pelajaran (Course)')
                        ->relationship('course', 'title')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('topic_id', null);
                            $set('sub_topic_id', null);
                        })
                        ->required(),
                    Select::make('topic_id')
                        ->label('Topik / Bab')
                        ->options(fn (Get $get): array => Topic::query()
                            ->where('course_id', $get('course_id'))
                            ->orderBy('sort_order')
                            ->pluck('title', 'id')
                            ->all())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('sub_topic_id', null);
                        }),
                    Select::make('sub_topic_id')
                        ->label('Sub Topik / Materi')
                        ->options(fn (Get $get): array => SubTopic::query()
                            ->where('topic_id', $get('topic_id'))
                            ->orderBy('sort_order')
                            ->pluck('title', 'id')
                            ->all())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?string $state): void {
                            if ($state !== null) {
                                $st = SubTopic::query()->find($state);
                                if ($st !== null) {
                                    $set('title', "{$st->code} — {$st->title}");
                                    if ($st->has_mandatory_practice) {
                                        $set('session_type', SessionType::Praktik->value);
                                    }
                                }
                            }
                        }),
                    Select::make('session_type')
                        ->label('Jenis Sesi')
                        ->options(SessionType::class)
                        ->default(SessionType::Teori)
                        ->required(),
                    TextInput::make('title')
                        ->label('Judul Sesi / Aktivitas')
                        ->maxLength(255)
                        ->placeholder('contoh: 1.1 — Keadaan Darurat di Kapal'),
                    Select::make('facility_id')
                        ->label('Fasilitas / Lab / Simulator')
                        ->relationship('facility', 'name', fn (Builder $query): Builder => $query->where('is_active', true))
                        ->searchable()
                        ->preload(),
                    Select::make('dosen_id')
                        ->label('Dosen Pengampu')
                        ->relationship(
                            'dosen',
                            'name',
                            fn (Builder $query): Builder => $query->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', UserRole::Dosen->value)),
                        )
                        ->searchable()
                        ->preload(),
                    DateTimePicker::make('waktu_mulai')
                        ->label('Waktu Mulai')
                        ->required()
                        ->timezone('Asia/Makassar')
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, ?string $state, Get $get): void {
                            if ($state !== null && $get('unlock_at') === null) {
                                $set('unlock_at', $state);
                            }
                        }),
                    DateTimePicker::make('waktu_selesai')
                        ->label('Waktu Selesai')
                        ->after('waktu_mulai')
                        ->required()
                        ->timezone('Asia/Makassar'),
                    DateTimePicker::make('unlock_at')
                        ->label('Waktu Buka Sub Topik (unlock_at)')
                        ->timezone('Asia/Makassar')
                        ->helperText('Waktu server WITA saat materi ini otomatis terbuka untuk angkatan terkait.'),

                    Section::make('Membuka Kunci Status')
                        ->columnSpanFull()
                        ->secondary()
                        ->schema([
                            Toggle::make('is_override_unlocked')
                                ->live()
                                ->label('Buka Paksa'),
                            TextInput::make('override_reason')
                                ->label('Alasan Override')
                                ->disabled(fn (Get $get): bool => ! $get('is_override_unlocked')),
                        ]),
                ]),
        ]);
    }
}
