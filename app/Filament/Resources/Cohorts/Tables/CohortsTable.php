<?php

declare(strict_types=1);

namespace App\Filament\Resources\Cohorts\Tables;

use App\Enums\CohortStatus;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class CohortsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama Angkatan')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                TextColumn::make('trainingProgram.code')
                    ->label('DKP')
                    ->badge()
                    ->color('info'),
                TextColumn::make('tanggal_mulai')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_selesai')
                    ->label('Selesai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tarunas_count')
                    ->counts('tarunas')
                    ->label('Peserta')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('training_program_id')
                    ->label('Program DKP')
                    ->relationship('trainingProgram', 'code'),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(CohortStatus::class),
            ])
            ->recordActions([
                Action::make('enrollTaruna')
                    ->label('Enroll Taruna')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('warning')
                    ->schema([
                        Select::make('taruna_ids')
                            ->label('Pilih Taruna / Catar(i)')
                            ->options(fn (): array => User::query()->role(UserRole::Taruna->value)->pluck('name', 'id')->all())
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required(),
                    ])
                    ->action(function (Cohort $record, array $data): void {
                        $record->tarunas()->syncWithoutDetaching($data['taruna_ids']);
                        Notification::make()
                            ->title('Taruna Berhasil Didaftarkan')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
