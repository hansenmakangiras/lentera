<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\PracticeGradings\Tables;

use App\Models\PracticeSubmission;
use App\Models\QuizAttempt;
use App\Models\SubTopicProgress;
use App\Services\GradingService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class PracticeGradingsTable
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
                TextColumn::make('cohort.name')
                    ->label('Angkatan (Cohort)')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('subTopic.title')
                    ->label('Sub-Topik Praktik')
                    ->wrap(),
                TextColumn::make('submitted_at')
                    ->label('Waktu Unggah (WITA)')
                    ->dateTime('d M Y H:i', 'Asia/Makassar')
                    ->sortable(),
                TextColumn::make('file_path')
                    ->label('Berkas Praktik')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'Lihat / Unduh Berkas' : '-')
                    ->url(fn (PracticeSubmission $record): ?string => $record->file_path ? route('submission.practice.download', $record) : null, true)
                    ->color('primary'),
                TextColumn::make('score')
                    ->label('Nilai')
                    ->placeholder('Belum dinilai')
                    ->alignRight()
                    ->weight('bold'),
                IconColumn::make('is_passed')
                    ->label('Kelulusan')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::OutlinedXCircle)
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->placeholder('Menunggu'),
                TextColumn::make('grader.name')
                    ->label('Penilai')
                    ->placeholder('-'),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Penilaian')
                    ->options([
                        'pending' => 'Menunggu Penilaian Dosen',
                        'passed' => 'Lulus Praktik',
                        'failed' => 'Tidak Lulus',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'pending' => $query->whereNull('score'),
                        'passed' => $query->where('is_passed', true),
                        'failed' => $query->where('is_passed', false),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('grade')
                    ->label('Beri Nilai')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('primary')
                    ->schema([
                        TextInput::make('score')
                            ->label('Nilai Praktik (0 - 100)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.5)
                            ->required()
                            ->default(fn (PracticeSubmission $record): ?float => $record->score !== null ? (float) $record->score : null)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, mixed $state, PracticeSubmission $record): void {
                                $passingGrade = (float) ($record->subTopic?->topic?->course->passing_grade ?? 70.0);
                                $set('is_passed', (float) $state >= $passingGrade);
                            }),
                        Toggle::make('is_passed')
                            ->label(fn (PracticeSubmission $record): string => 'Nyatakan LULUS Praktik (Standar Mata Pelajaran >= '.number_format((float) ($record->subTopic?->topic?->course->passing_grade ?? 70.0), 2).')')
                            ->default(fn (PracticeSubmission $record): bool => (bool) $record->is_passed),
                        Textarea::make('evaluation_notes')
                            ->label('Catatan Evaluasi / Rubrik Praktik dari Instruktur')
                            ->rows(3)
                            ->default(fn (PracticeSubmission $record): ?string => $record->evaluation_notes),
                    ])
                    ->action(function (PracticeSubmission $record, array $data, GradingService $gradingService): void {
                        $score = (float) $data['score'];
                        $isPassed = (bool) $data['is_passed'];
                        $notes = $data['evaluation_notes'] ?? null;
                        $grader = auth()->user();

                        $record->forceFill([
                            'score' => $score,
                            'is_passed' => $isPassed,
                            'evaluation_notes' => $notes,
                            'graded_by' => $grader?->id,
                            'graded_at' => CarbonImmutable::now('Asia/Makassar'),
                        ])->save();

                        if ($record->taruna !== null && $record->subTopic !== null) {
                            if ($isPassed) {
                                $subTopic = $record->subTopic;
                                $subTopic->loadMissing('quiz');
                                $hasPublishedQuiz = $subTopic->quiz !== null && (bool) $subTopic->quiz->is_published;

                                $quizPassed = true;
                                if ($hasPublishedQuiz) {
                                    $quizPassed = QuizAttempt::query()
                                        ->where('cohort_id', $record->cohort_id)
                                        ->where('user_id', $record->taruna->id)
                                        ->where('quiz_id', $subTopic->quiz->id)
                                        ->where('is_passed', true)
                                        ->exists();
                                }

                                if ($quizPassed) {
                                    SubTopicProgress::query()->updateOrCreate(
                                        [
                                            'user_id' => $record->taruna->id,
                                            'sub_topic_id' => $record->subTopic->id,
                                            'cohort_id' => $record->cohort_id,
                                        ],
                                        [
                                            'completed_at' => CarbonImmutable::now('Asia/Makassar'),
                                        ]
                                    );
                                }
                            } else {
                                SubTopicProgress::query()
                                    ->where('user_id', $record->taruna->id)
                                    ->where('sub_topic_id', $record->subTopic->id)
                                    ->where('cohort_id', $record->cohort_id)
                                    ->update(['completed_at' => null]);
                            }
                        }

                        $course = $record->subTopic?->topic?->course;
                        if ($record->cohort !== null && $course !== null && $record->taruna !== null) {
                            $gradingService->recalculateCourseGrade($record->cohort, $course, $record->taruna);
                        }

                        activity('penilaian')
                            ->causedBy($grader)
                            ->performedOn($record)
                            ->withProperties([
                                'taruna_id' => $record->user_id,
                                'sub_topic_id' => $record->sub_topic_id,
                                'score' => $score,
                                'is_passed' => $isPassed,
                            ])
                            ->log("Penilaian laporan praktik {$record->subTopic?->title} taruna {$record->taruna?->name}: Nilai {$score} (".($isPassed ? 'LULUS' : 'TIDAK LULUS').').');

                        Notification::make()
                            ->title('Nilai Praktik Berhasil Disimpan')
                            ->body("Nilai praktik taruna {$record->taruna?->name} telah diperbarui menjadi {$score} (".($isPassed ? 'LULUS' : 'TIDAK LULUS').').')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
