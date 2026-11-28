<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinalExams\Tables;

use App\Models\FinalExam;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class FinalExamsTable
{
    public static function configure(Table $table, ?User $lecturer = null): Table
    {
        return $table
            ->columns([
                TextColumn::make('course.code')
                    ->label('Mata Pelajaran')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul Ujian Akhir')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('questions_count')
                    ->label('Soal')
                    ->counts('questions')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                TextColumn::make('pg_weight')
                    ->label('Bobot PG/Esai/Praktik')
                    ->state(fn (FinalExam $record): string => "{$record->pg_weight}% / {$record->essay_weight}% / {$record->practice_weight}%")
                    ->badge()
                    ->color('gray'),
                TextColumn::make('passing_grade')
                    ->label('Passing Grade')
                    ->alignRight(),
                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('course_id')
                    ->label('Mata Pelajaran')
                    ->relationship(
                        'course',
                        'title',
                        fn (Builder $query): Builder => $lecturer instanceof User
                            ? $query->whereHas('lecturers', fn (Builder $q): Builder => $q->where('users.id', $lecturer->id))
                            : $query
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
