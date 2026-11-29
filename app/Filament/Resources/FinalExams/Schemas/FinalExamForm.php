<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinalExams\Schemas;

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\User;
use Closure;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class FinalExamForm
{
    public static function configure(Schema $schema, ?User $lecturer = null): Schema
    {
        $isMultipleChoice = static function (Get $get): bool {
            $type = $get('question_type');
            $resolved = $type instanceof QuestionType ? $type : QuestionType::tryFrom((string) $type);

            return $resolved === QuestionType::MultipleChoice;
        };

        return $schema->components([
            Section::make('Identitas & Pengaturan Ujian Akhir Diklat')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        Select::make('course_id')
                            ->label('Mata Pelajaran')
                            ->options(fn (): array => Course::query()
                                ->when(
                                    $lecturer instanceof User,
                                    fn (Builder $query): Builder => $query->whereHas('lecturers', fn (Builder $q): Builder => $q->where('users.id', $lecturer->id))
                                )
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Course $course): array => [
                                    $course->id => "[{$course->code}] {$course->title}",
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->unique(ignoreRecord: true)
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($lecturer): void {
                                if (! $lecturer instanceof User || blank($value)) {
                                    return;
                                }

                                $allowed = Course::query()
                                    ->where('id', (int) $value)
                                    ->whereHas('lecturers', fn (Builder $q): Builder => $q->where('users.id', $lecturer->id))
                                    ->exists();

                                if (! $allowed) {
                                    $fail('Anda hanya dapat mengelola Ujian Akhir pada mata pelajaran yang Anda ampu.');
                                }
                            })
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul Ujian Akhir')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('passing_grade')
                            ->label('Batas Nilai Lulus (Passing Grade)')
                            ->numeric()
                            ->default(70.00)
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01)
                            ->required(),
                        TextInput::make('duration_minutes')
                            ->label('Durasi Ujian (Menit)')
                            ->numeric()
                            ->default(90)
                            ->minValue(1)
                            ->required(),
                        Toggle::make('has_practice_component')
                            ->label('Sertakan Komponen Unggah Praktik')
                            ->default(true)
                            ->live()
                            ->afterStateUpdated(function (Set $set, mixed $state): void {
                                if (! $state) {
                                    $set('practice_weight', 0);
                                }
                            }),
                        Toggle::make('is_published')
                            ->label('Publikasikan Ujian Akhir ke Taruna')
                            ->default(true),
                        Toggle::make('shuffle_questions')
                            ->label('Acak Urutan Soal Ujian')
                            ->helperText('Urutan butir soal ujian akhir akan diacak otomatis saat dikerjakan taruna.')
                            ->default(false),
                        Toggle::make('shuffle_options')
                            ->label('Acak Urutan Pilihan Jawaban')
                            ->helperText('Opsi pilihan ganda ujian akhir akan diacak untuk menjaga integritas asesmen.')
                            ->default(false),
                    ]),
                    Textarea::make('description')
                        ->label('Deskripsi / Ketentuan Umum Ujian Akhir')
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('practice_instructions')
                        ->label('Petunjuk Komponen Praktik Ujian Akhir')
                        ->rows(3)
                        ->visible(fn (Get $get): bool => (bool) $get('has_practice_component'))
                        ->columnSpanFull(),
                ]),

            Section::make('Pembobotan Komponen Ujian Akhir (Total Wajib = 100%)')
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)->columnSpanFull()->schema([
                        TextInput::make('pg_weight')
                            ->label('Bobot Pilihan Ganda (%)')
                            ->numeric()
                            ->default(40)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $hasPractice = (bool) $get('has_practice_component');
                                $practiceWeight = $hasPractice ? (int) $get('practice_weight') : 0;
                                $sum = (int) $value + (int) $get('essay_weight') + $practiceWeight;

                                if ($sum !== 100) {
                                    $fail("Total bobot komponen Ujian Akhir wajib tepat 100% (saat ini: {$sum}%).");
                                }
                            }),
                        TextInput::make('essay_weight')
                            ->label('Bobot Esai Reflektif (%)')
                            ->numeric()
                            ->default(30)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('practice_weight')
                            ->label('Bobot Komponen Praktik (%)')
                            ->numeric()
                            ->default(30)
                            ->minValue(0)
                            ->maxValue(100)
                            ->disabled(fn (Get $get): bool => ! $get('has_practice_component'))
                            ->dehydrated()
                            ->required(),
                    ]),
                ]),

            Section::make('Daftar Soal Ujian Akhir (Pilihan Ganda & Esai)')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('questions')
                        ->label('Butir Soal Ujian')
                        ->relationship('questions')
                        ->orderColumn('sort_order')
                        ->defaultItems(0)
                        ->columnSpanFull()
                        ->schema([
                            Grid::make(3)->schema([
                                Select::make('question_type')
                                    ->label('Tipe Soal')
                                    ->options(QuestionType::class)
                                    ->default(QuestionType::MultipleChoice)
                                    ->live()
                                    ->required(),
                                TextInput::make('max_score')
                                    ->label('Bobot Poin Maksimal')
                                    ->numeric()
                                    ->default(10.00)
                                    ->minValue(0.5)
                                    ->step(0.5)
                                    ->required(),
                                TextInput::make('sort_order')
                                    ->label('Urutan')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required(),
                            ]),
                            Textarea::make('question_text')
                                ->label('Pertanyaan')
                                ->required()
                                ->rows(2),
                            KeyValue::make('options')
                                ->label('Pilihan Jawaban (Khusus Pilihan Ganda)')
                                ->keyLabel('Kode Opsi (A/B/C/D)')
                                ->valueLabel('Teks Pilihan')
                                ->default(['A' => '', 'B' => '', 'C' => '', 'D' => ''])
                                ->visible($isMultipleChoice)
                                ->required($isMultipleChoice),
                            TextInput::make('correct_option')
                                ->label('Kunci Jawaban (misal: A)')
                                ->maxLength(10)
                                ->visible($isMultipleChoice)
                                ->required($isMultipleChoice),
                        ]),
                ]),
        ]);
    }
}
