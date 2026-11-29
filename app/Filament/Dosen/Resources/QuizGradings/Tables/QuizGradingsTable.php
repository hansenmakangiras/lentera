<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\QuizGradings\Tables;

use App\Enums\GradingStatus;
use App\Enums\QuestionType;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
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

final class QuizGradingsTable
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
                TextColumn::make('quiz.title')
                    ->label('Kuis Pembelajaran')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('attempt_number')
                    ->label('Percobaan')
                    ->alignCenter(),
                TextColumn::make('auto_score')
                    ->label('Nilai PG (Auto)')
                    ->alignRight()
                    ->placeholder('-'),
                TextColumn::make('essay_score')
                    ->label('Nilai Esai')
                    ->alignRight()
                    ->placeholder('Menunggu'),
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
                        GradingStatus::PendingReview => 'Perlu Koreksi Esai',
                        GradingStatus::Graded => 'Selesai Dinilai',
                        default => $state->getLabel(),
                    }),
                IconColumn::make('is_passed')
                    ->label('Lulus Kuis')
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
                        GradingStatus::PendingReview->value => 'Menunggu Koreksi Esai Dosen',
                        GradingStatus::Graded->value => 'Sudah Dinilai Lengkap',
                    ]),
            ])
            ->recordActions([
                Action::make('grade_essay')
                    ->label('Koreksi Esai')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->visible(fn (QuizAttempt $record): bool => $record->answers->contains(
                        fn (QuizAnswer $answer): bool => $answer->question?->question_type === QuestionType::Essay
                    ))
                    ->schema(function (QuizAttempt $record): array {
                        $record->loadMissing('answers.question');
                        $essayAnswers = $record->answers->filter(
                            fn (QuizAnswer $answer): bool => $answer->question?->question_type === QuestionType::Essay
                        );

                        if ($essayAnswers->isEmpty()) {
                            return [
                                TextEntry::make('info')
                                    ->label('Informasi')
                                    ->state('Kuis ini tidak memiliki pertanyaan esai atau seluruh jawaban berupa pilihan ganda.'),
                            ];
                        }

                        $fields = [];

                        foreach ($essayAnswers as $answer) {
                            $question = $answer->question;
                            $fields[] = Section::make("Pertanyaan Esai: {$question->question_text}")
                                ->description("Bobot Maksimal: {$question->max_score} poin")
                                ->schema([
                                    TextEntry::make("answer_text_{$answer->id}")
                                        ->label('Jawaban yang Diketik Taruna')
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
                                        ->label('Komentar / Masukan Dosen')
                                        ->default($answer->feedback)
                                        ->rows(2),
                                ]);
                        }

                        return $fields;
                    })
                    ->action(function (QuizAttempt $record, array $data, GradingService $gradingService): void {
                        $record->loadMissing('answers.question');
                        $essayAnswers = $record->answers->filter(
                            fn (QuizAnswer $answer): bool => $answer->question?->question_type === QuestionType::Essay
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

                        $gradedAttempt = $gradingService->gradeQuizAttempt($record, auth()->user());

                        activity('koreksi_esai')
                            ->causedBy(auth()->user())
                            ->performedOn($gradedAttempt)
                            ->withProperties([
                                'quiz_id' => $gradedAttempt->quiz_id,
                                'taruna_id' => $gradedAttempt->user_id,
                                'total_score' => $gradedAttempt->total_score,
                                'is_passed' => $gradedAttempt->is_passed,
                            ])
                            ->log("Koreksi esai kuis {$gradedAttempt->quiz?->title} taruna {$gradedAttempt->taruna?->name}: Skor total {$gradedAttempt->total_score} (".($gradedAttempt->is_passed ? 'LULUS' : 'REMEDIAL').').');

                        Notification::make()
                            ->title('Koreksi Esai Disimpan')
                            ->body('Nilai esai kuis berhasil diperbarui dan skor total telah dihitung ulang secara otomatis.')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
