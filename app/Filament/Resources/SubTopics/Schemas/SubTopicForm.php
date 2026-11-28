<?php

declare(strict_types=1);

namespace App\Filament\Resources\SubTopics\Schemas;

use App\Models\Topic;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class SubTopicForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Sub-Topik Modul Pembelajaran')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        Select::make('topic_id')
                            ->label('Bab / Topik Mata Pelajaran')
                            ->options(fn (): array => Topic::query()
                                ->with('course')
                                ->orderBy('course_id')
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (Topic $topic): array => [
                                    $topic->id => '['.($topic->course->code ?? '-')."] {$topic->title}",
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label('Kode Sub-Topik')
                            ->required()
                            ->maxLength(30)
                            ->placeholder('contoh: 1.1'),
                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul Sub-Topik')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('has_mandatory_practice')
                            ->label('Wajib Mengunggah Praktik Mandiri')
                            ->default(false)
                            ->columnSpanFull(),
                    ]),
                    Textarea::make('summary')
                        ->label('Ringkasan Kompetensi & Indikator')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
