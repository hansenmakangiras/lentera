<?php

declare(strict_types=1);

namespace App\Filament\Resources\LearningMaterials\Tables;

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

final class LearningMaterialsTable
{
    public static function configure(Table $table, ?User $lecturer = null): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('subTopic.topic.course.code')
                    ->label('Mata Pelajaran')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('subTopic.title')
                    ->label('Sub-Topik')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Judul Materi')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('material_type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('illustrations_count')
                    ->label('Ilustrasi')
                    ->counts('illustrations')
                    ->badge()
                    ->color('gray')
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
                        'subTopic.topic.course',
                        'title',
                        fn (Builder $query): Builder => $lecturer instanceof User
                            ? $query->whereHas('lecturers', fn (Builder $q): Builder => $q->where('users.id', $lecturer->id))
                            : $query
                    )
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('subTopic.topic', fn (Builder $q): Builder => $q->where('course_id', (int) $data['value']))
                        : $query),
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
