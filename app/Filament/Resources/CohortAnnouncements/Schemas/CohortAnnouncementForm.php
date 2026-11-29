<?php

declare(strict_types=1);

namespace App\Filament\Resources\CohortAnnouncements\Schemas;

use App\Enums\AnnouncementPriority;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class CohortAnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Pengumuman Angkatan Diklat')
                ->description('Buat pengumuman penting bagi seluruh taruna/i pada angkatan diklat tertentu.')
                ->columns(2)
                ->schema([
                    Select::make('cohort_id')
                        ->label('Angkatan Diklat (Cohort)')
                        ->relationship('cohort', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('priority')
                        ->label('Tingkat Prioritas')
                        ->options(AnnouncementPriority::class)
                        ->default(AnnouncementPriority::Info)
                        ->required(),

                    TextInput::make('title')
                        ->label('Judul Pengumuman')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    RichEditor::make('content')
                        ->label('Isi Pengumuman')
                        ->required()
                        ->columnSpanFull(),

                    DatePicker::make('published_at')
                        ->label('Tanggal Publikasi')
                        ->default(now())
                        ->required(),

                    DatePicker::make('expires_at')
                        ->label('Berlaku Hingga')
                        ->helperText('Kosongkan jika pengumuman berlaku terus selama diklat berjalan.')
                        ->nullable(),

                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->helperText('Hanya pengumuman aktif yang tampil di portal taruna.')
                        ->default(true),
                ]),
        ]);
    }
}
