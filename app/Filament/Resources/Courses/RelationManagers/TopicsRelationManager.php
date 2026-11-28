<?php

declare(strict_types=1);

namespace App\Filament\Resources\Courses\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class TopicsRelationManager extends RelationManager
{
    protected static string $relationship = 'topics';

    protected static ?string $title = 'Bab / Topik & Sub-Topik Kurikulum';

    protected static ?string $modelLabel = 'Bab / Topik';

    protected static ?string $pluralModelLabel = 'Bab / Topik';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)->columnSpanFull()->schema([
                    TextInput::make('code')
                        ->label('Kode Bab')
                        ->required()
                        ->maxLength(30)
                        ->placeholder('contoh: BAB-I'),
                    TextInput::make('title')
                        ->label('Judul Bab / Topik')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),
                    TextInput::make('sort_order')
                        ->label('Urutan')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required(),
                ]),
                Textarea::make('description')
                    ->label('Deskripsi Singkat Bab')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('subTopics')
                    ->label('Daftar Sub-Topik Modul')
                    ->relationship('subTopics')
                    ->orderColumn('sort_order')
                    ->defaultItems(0)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('code')
                                ->label('Kode')
                                ->required()
                                ->maxLength(30)
                                ->placeholder('1.1'),
                            TextInput::make('title')
                                ->label('Judul Sub-Topik')
                                ->required()
                                ->maxLength(255)
                                ->columnSpan(2),
                            TextInput::make('sort_order')
                                ->label('Urutan')
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->required(),
                        ]),
                        Toggle::make('has_mandatory_practice')
                            ->label('Wajib Mengunggah Praktik Mandiri')
                            ->default(false),
                        Textarea::make('summary')
                            ->label('Ringkasan Kompetensi Sub-Topik')
                            ->rows(2),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('code')
                    ->label('Kode Bab')
                    ->badge()
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Judul Bab / Topik')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('sub_topics_count')
                    ->label('Jumlah Sub-Topik')
                    ->counts('subTopics')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
