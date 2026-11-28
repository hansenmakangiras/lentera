<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenCourses\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class DosenCourseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kurikulum & Pembobotan')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('code')->label('Kode'),
                            TextEntry::make('title')->label('Judul Mata Pelajaran'),
                            TextEntry::make('trainingProgram.name')->label('Program Diklat DKP')->placeholder('-'),
                            TextEntry::make('jp')->label('Jam Pelajaran (JP)')->suffix(' JP'),
                            TextEntry::make('passing_grade')->label('Passing Grade'),
                            TextEntry::make('stcw_competence_code')->label('Standar STCW')->placeholder('-'),
                            TextEntry::make('bobot_teori_kuis')->label('Bobot Teori & Kuis')->suffix('%'),
                            TextEntry::make('bobot_praktik')->label('Bobot Praktik')->suffix('%'),
                            TextEntry::make('bobot_ujian_akhir')->label('Bobot Ujian Akhir')->suffix('%'),
                        ]),
                        TextEntry::make('description')->label('Deskripsi Silabus')->placeholder('-'),
                    ]),

                Section::make('Struktur Bab & Sub-Topik Pembelajaran')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('topics')
                            ->label('Daftar Bab / Topik')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextEntry::make('code')->label('Kode Bab')->weight('bold'),
                                    TextEntry::make('title')->label('Judul Bab')->columnSpan(2),
                                ]),
                                RepeatableEntry::make('subTopics')
                                    ->label('Sub-Topik Modul')
                                    ->schema([
                                        Grid::make(4)->schema([
                                            TextEntry::make('code')->label('Kode')->weight('bold'),
                                            TextEntry::make('title')->label('Judul Sub-Topik')->columnSpan(2),
                                            IconEntry::make('has_mandatory_practice')
                                                ->label('Praktik Wajib')
                                                ->boolean(),
                                        ]),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
