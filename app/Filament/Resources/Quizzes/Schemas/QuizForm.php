<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quizzes\Schemas;

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\SubTopic;
use App\Models\Topic;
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

final class QuizForm
{
    public static function configure(Schema $schema, ?User $lecturer = null): Schema
    {
        $isMultipleChoice = static function (Get $get): bool {
            $type = $get('question_type');
            $resolved = $type instanceof QuestionType ? $type : QuestionType::tryFrom((string) $type);

            return $resolved === QuestionType::MultipleChoice;
        };

        return $schema->components([
            Section::make('Konfigurasi Kuis Evaluasi Sub-Topik')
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
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('topic_id', null);
                                $set('sub_topic_id', null);
                            })
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($lecturer): void {
                                if (! $lecturer instanceof User || blank($value)) {
                                    return;
                                }

                                $allowed = Course::query()
                                    ->where('id', (int) $value)
                                    ->whereHas('lecturers', fn (Builder $q): Builder => $q->where('users.id', $lecturer->id))
                                    ->exists();

                                if (! $allowed) {
                                    $fail('Anda hanya dapat mengelola kuis pada mata pelajaran yang Anda ampu.');
                                }
                            })
                            ->required(),
                        Select::make('topic_id')
                            ->label('Topik / Bab (Opsional)')
                            ->options(fn (Get $get): array => Topic::query()
                                ->where('course_id', $get('course_id'))
                                ->orderBy('sort_order')
                                ->pluck('title', 'id')
                                ->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('sub_topic_id', null))
                            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if (blank($value) || blank($get('course_id'))) {
                                    return;
                                }

                                $valid = Topic::query()
                                    ->where('id', (int) $value)
                                    ->where('course_id', (int) $get('course_id'))
                                    ->exists();

                                if (! $valid) {
                                    $fail('Topik tidak sesuai dengan mata pelajaran yang dipilih.');
                                }
                            }),
                        Select::make('sub_topic_id')
                            ->label('Sub-Topik Modul')
                            ->options(fn (Get $get): array => SubTopic::query()
                                ->when(
                                    filled($get('topic_id')),
                                    fn (Builder $q): Builder => $q->where('topic_id', (int) $get('topic_id')),
                                    fn (Builder $q): Builder => $q->whereHas('topic', fn (Builder $tq): Builder => $tq->where('course_id', (int) $get('course_id')))
                                )
                                ->when(
                                    $lecturer instanceof User,
                                    fn (Builder $q): Builder => $q->whereHas('topic.course.lecturers', fn (Builder $lq): Builder => $lq->where('users.id', $lecturer->id))
                                )
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (SubTopic $st): array => [
                                    $st->id => "{$st->code} — {$st->title}",
                                ])
                                ->all())
                            ->searchable()
                            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $lecturer): void {
                                if (blank($value) || blank($get('course_id'))) {
                                    return;
                                }

                                $query = SubTopic::query()
                                    ->where('id', (int) $value)
                                    ->whereHas('topic', fn (Builder $tq): Builder => $tq->where('course_id', (int) $get('course_id')));

                                if (filled($get('topic_id'))) {
                                    $query->where('topic_id', (int) $get('topic_id'));
                                }

                                if ($lecturer instanceof User) {
                                    $query->whereHas('topic.course.lecturers', fn (Builder $lq): Builder => $lq->where('users.id', $lecturer->id));
                                }

                                if (! $query->exists()) {
                                    $fail('Sub-topik tidak valid untuk mata pelajaran yang dipilih.');
                                }
                            })
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul Kuis')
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
                            ->label('Durasi Pengerjaan (Menit)')
                            ->numeric()
                            ->default(30)
                            ->minValue(1)
                            ->required(),
                        TextInput::make('max_attempts')
                            ->label('Maksimal Percobaan')
                            ->numeric()
                            ->default(3)
                            ->minValue(1)
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Publikasikan Kuis ke Taruna')
                            ->default(true),
                        Toggle::make('shuffle_questions')
                            ->label('Acak Urutan Soal')
                            ->helperText('Urutan butir soal kuis akan diacak otomatis saat dikerjakan taruna.')
                            ->default(false),
                        Toggle::make('shuffle_options')
                            ->label('Acak Urutan Pilihan Jawaban')
                            ->helperText('Opsi pilihan ganda akan diacak untuk mencegah kecurangan evaluasi.')
                            ->default(false),
                    ]),
                    Textarea::make('description')
                        ->label('Petunjuk / Deskripsi Kuis')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Daftar Soal Kuis (Pilihan Ganda & Esai)')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('questions')
                        ->label('Butir Soal')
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
