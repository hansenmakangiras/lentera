<?php

declare(strict_types=1);

namespace App\Filament\Resources\Courses\Schemas;

use App\Enums\UserRole;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Mata Pelajaran & Standar Kompetensi')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        Select::make('training_program_id')
                            ->label('Program DKP Non-Revalidasi')
                            ->relationship('trainingProgram', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('code')
                            ->label('Kode Mata Pelajaran')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('contoh: BST-01, AFF-01'),
                        TextInput::make('title')
                            ->label('Nama Mata Pelajaran')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('stcw_competence_code')
                            ->label('Kode Kompetensi STCW')
                            ->placeholder('contoh: STCW Code Section A-VI/1'),
                        TextInput::make('imo_model_course_ref')
                            ->label('Referensi IMO Model Course')
                            ->placeholder('contoh: IMO Model Course 1.19'),
                        TextInput::make('jp')
                            ->label('Jam Pelajaran (JP)')
                            ->numeric()
                            ->default(10)
                            ->required(),
                        TextInput::make('passing_grade')
                            ->label('Batas Nilai Kelulusan (Passing Grade)')
                            ->numeric()
                            ->default(70.00)
                            ->step(0.01)
                            ->required(),
                        Select::make('lecturers')
                            ->label('Dosen / Instruktur Pengampu')
                            ->relationship(
                                'lecturers',
                                'name',
                                fn (Builder $query): Builder => $query->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', UserRole::Dosen->value)),
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->columnSpanFull(),
                    ]),
                    Textarea::make('description')
                        ->label('Silabus / Deskripsi Ringkas')
                        ->columnSpanFull(),
                ]),

            Section::make('Konfigurasi Pembobotan Nilai Akhir (Total Wajib = 100%)')
                ->description('Bobot Teori & Kuis + Bobot Praktik + Bobot Ujian Akhir = 100%')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Grid::make(3)->columnSpanFull()->schema([
                        TextInput::make('bobot_teori_kuis')
                            ->label('Bobot Teori & Kuis (%)')
                            ->numeric()
                            ->default(30)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('bobot_praktik')
                            ->label('Bobot Praktik (%)')
                            ->numeric()
                            ->default(30)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('bobot_ujian_akhir')
                            ->label('Bobot Ujian Akhir (%)')
                            ->numeric()
                            ->default(40)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $sum = (int) $get('bobot_teori_kuis') + (int) $get('bobot_praktik') + (int) $value;

                                if ($sum !== 100) {
                                    $fail("Total bobot (Teori & Kuis + Praktik + Ujian Akhir) wajib tepat 100% (saat ini: {$sum}%).");
                                }
                            }),
                    ]),
                ]),
        ]);
    }
}
