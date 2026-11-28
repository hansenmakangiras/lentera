<?php

declare(strict_types=1);

namespace App\Filament\Resources\Quizzes\Tables;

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

final class QuizzesTable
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
                TextColumn::make('subTopic.title')
                    ->label('Sub-Topik')
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('title')
                    ->label('Judul Kuis')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('questions_count')
                    ->label('Soal')
                    ->counts('questions')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                TextColumn::make('passing_grade')
                    ->label('Passing Grade')
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('max_attempts')
                    ->label('Maks. Coba')
                    ->alignCenter(),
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
