<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\FinalExamGradings\Tables;

use App\Enums\GradingStatus;
use App\Enums\QuestionType;
use App\Models\FinalExamAnswer;
use App\Models\FinalExamAttempt;
use App\Services\GradingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class FinalExamGradingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('taruna.identity_number')
                    ->label('NIT / NRP')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('taruna.name')
                    ->label('Nama Taruna')
                    ->searchable(),
                TextColumn::make('finalExam.title')
                    ->label('Ujian Akhir Diklat')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('pg_score')
                    ->label('Skor PG')
                    ->alignRight()
                    ->placeholder('-'),
                TextColumn::make('essay_score')
                    ->label('Skor Esai')
                    ->alignRight()
                    ->placeholder('Menunggu'),
                TextColumn::make('practice_score')
                    ->label('Skor Praktik')
                    ->alignRight()
                    ->placeholder('N/A'),
                TextColumn::make('practice_file_path')
                    ->label('File Praktik')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'Unduh Berkas' : '-')
                    ->url(fn (FinalExamAttempt $record): ?string => $record->practice_file_path ? route('submission.final-exam.download', $record) : null, true)
                    ->color('primary'),
                TextColumn::make('total_score')
                    ->label('Total Nilai')
                    ->alignRight()
                    ->weight('bold')
                    ->placeholder('Belum lengkap'),
                TextColumn::make('grading_status')
                    ->label('Status Koreksi')
                    ->badge()
                    ->color(fn (GradingStatus $state): string => match ($state) {
                        GradingStatus::PendingReview => 'warning',
                        GradingStatus::Graded => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (GradingStatus $state): string => match ($state) {
                        GradingStatus::PendingReview => 'Perlu Penilaian Dosen',
                        GradingStatus::Graded => 'Selesai Dinilai',
                        default => $state->getLabel(),
                    }),
                IconColumn::make('is_passed')
                    ->label('Kelulusan')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::OutlinedXCircle)
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->placeholder('Menunggu'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('grading_status')
                    ->label('Status Koreksi')
                    ->options([
                        GradingStatus::PendingReview->value => 'Menunggu Penilaian Dosen',
                        GradingStatus::Graded->value => 'Sudah Selesai Dinilai',
                    ]),
            ])
            ->recordActions([
                Action::make('grade_exam')
                    ->label('Koreksi & Nilai Ujian')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->schema(function (FinalExamAttempt $record): array {
                        $record->loadMissing(['answers.question', 'finalExam']);
                        $exam = $record->finalExam;
                        $essayAnswers = $record->answers->filter(
                            fn (FinalExamAnswer $answer): bool => $answer->question?->question_type === QuestionType::Essay
                        );

                        $fields = [];

                        if ($exam->has_practice_component) {
                            $fields[] = Section::make('Penilaian Komponen Praktik Ujian Akhir')
                                ->description("Bobot Praktik: {$exam->practice_weight}%")
                                ->schema([
                                    TextEntry::make('practice_file_info')
                                        ->label('Berkas Hasil Praktik Taruna')
                                        ->state(
                                            $record->practice_file_path
                                                ? 'Telah diunggah oleh taruna (lihat kolom berkas di tabel untuk mengunduh).'
                                                : 'Taruna belum mengunggah berkas praktik.'
                                        ),
                                    TextInput::make('practice_score')
                                        ->label('Nilai Komponen Praktik (0 - 100)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->step(0.5)
                                        ->default($record->practice_score !== null ? (float) $record->practice_score : null)
                                        ->required(filled($record->practice_file_path)),
                                ]);
                        }

                        foreach ($essayAnswers as $answer) {
                            $question = $answer->question;
                            $fields[] = Section::make("Pertanyaan Esai: {$question->question_text}")
                                ->description("Bobot Maksimal Soal: {$question->max_score} poin")
                                ->schema([
                                    TextEntry::make("answer_text_{$answer->id}")
                                        ->label('Jawaban Taruna')
                                        ->state($answer->essay_answer ?: '(Kosong / Tidak dijawab)'),
                                    TextInput::make("score_{$answer->id}")
                                        ->label("Nilai Dosen (0 - {$question->max_score})")
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue((float) $question->max_score)
                                        ->step(0.5)
                                        ->default($answer->score !== null ? (float) $answer->score : null)
                                        ->required(),
                                    Textarea::make("feedback_{$answer->id}")
                                        ->label('Komentar / Feedback Soal')
                                        ->default($answer->feedback)
                                        ->rows(2),
                                ]);
                        }

                        if ($fields === []) {
                            $fields[] = TextEntry::make('info')
                                ->label('Informasi')
                                ->state('Ujian ini hanya terdiri dari Pilihan Ganda otomatis tanpa komponen esai atau praktik tambahan.');
                        }

                        return $fields;
                    })
                    ->action(function (FinalExamAttempt $record, array $data, GradingService $gradingService): void {
                        $record->loadMissing(['answers.question', 'finalExam']);
                        $exam = $record->finalExam;

                        if ($exam->has_practice_component && array_key_exists('practice_score', $data)) {
                            $record->practice_score = number_format((float) $data['practice_score'], 2, '.', '');
                            $record->save();
                        }

                        $essayAnswers = $record->answers->filter(
                            fn (FinalExamAnswer $answer): bool => $answer->question?->question_type === QuestionType::Essay
                        );

                        foreach ($essayAnswers as $answer) {
                            $scoreKey = "score_{$answer->id}";
                            $feedbackKey = "feedback_{$answer->id}";

                            if (array_key_exists($scoreKey, $data)) {
                                $answer->forceFill([
                                    'score' => (float) $data[$scoreKey],
                                    'feedback' => $data[$feedbackKey] ?? null,
                                ])->save();
                            }
                        }

                        $gradedExam = $gradingService->gradeFinalExamAttempt($record, auth()->user());

                        activity('penilaian_ujian')
                            ->causedBy(auth()->user())
                            ->performedOn($gradedExam)
                            ->withProperties([
                                'exam_id' => $gradedExam->final_exam_id,
                                'taruna_id' => $gradedExam->user_id,
                                'total_score' => $gradedExam->total_score,
                                'is_passed' => $gradedExam->is_passed,
                            ])
                            ->log("Penilaian ujian akhir {$gradedExam->finalExam?->title} taruna {$gradedExam->taruna?->name}: Skor total {$gradedExam->total_score} (".($gradedExam->is_passed ? 'LULUS' : 'TIDAK LULUS').').');

                        Notification::make()
                            ->title('Penilaian Ujian Akhir Selesai')
                            ->body('Seluruh nilai ujian akhir telah dihitung dan nilai kumulatif kelulusan DKP diperbarui.')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
