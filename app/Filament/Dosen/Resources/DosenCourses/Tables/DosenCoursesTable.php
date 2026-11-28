<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenCourses\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class DosenCoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Mata Pelajaran')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Nama Mata Pelajaran')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('trainingProgram.name')
                    ->label('Program Diklat')
                    ->searchable(),
                TextColumn::make('topics_count')
                    ->label('Jumlah Bab (Topics)')
                    ->counts('topics'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
