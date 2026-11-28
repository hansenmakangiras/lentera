<?php

declare(strict_types=1);

namespace App\Filament\Resources\LearningMaterials\Schemas;

use App\Enums\MaterialType;
use App\Models\SubTopic;
use App\Models\User;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class LearningMaterialForm
{
    public static function configure(Schema $schema, ?User $lecturer = null): Schema
    {
        return $schema->components([
            Section::make('Identitas & Konten Materi Pembelajaran')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        Select::make('sub_topic_id')
                            ->label('Sub-Topik Modul')
                            ->options(fn (): array => SubTopic::query()
                                ->with('topic.course')
                                ->when(
                                    $lecturer instanceof User,
                                    fn (Builder $query): Builder => $query->whereHas(
                                        'topic.course.lecturers',
                                        fn (Builder $q): Builder => $q->where('users.id', $lecturer->id)
                                    )
                                )
                                ->orderBy('topic_id')
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (SubTopic $subTopic): array => [
                                    $subTopic->id => '['.($subTopic->topic?->course->code ?? '-')."] {$subTopic->code} — {$subTopic->title}",
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($lecturer): void {
                                if (! $lecturer instanceof User || blank($value)) {
                                    return;
                                }

                                $allowed = SubTopic::query()
                                    ->where('id', (int) $value)
                                    ->whereHas('topic.course.lecturers', fn (Builder $q): Builder => $q->where('users.id', $lecturer->id))
                                    ->exists();

                                if (! $allowed) {
                                    $fail('Anda hanya dapat mengelola materi pada mata pelajaran yang Anda ampu.');
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label('Judul Materi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('material_type')
                            ->label('Jenis Materi')
                            ->options(MaterialType::class)
                            ->default(MaterialType::Teori)
                            ->required(),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Publikasikan ke Taruna')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
                    Textarea::make('structured_content')
                        ->label('Konten Materi Terstruktur')
                        ->required()
                        ->rows(8)
                        ->columnSpanFull(),
                    Textarea::make('practice_worksheet_instructions')
                        ->label('Petunjuk Praktik Lapangan / Lembar Kerja (Opsional)')
                        ->rows(4)
                        ->columnSpanFull(),
                ]),

            Section::make('Galeri Ilustrasi Teknis')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('illustrations')
                        ->label('Ilustrasi / Diagram Pendukung')
                        ->relationship('illustrations')
                        ->orderColumn('sort_order')
                        ->defaultItems(0)
                        ->columnSpanFull()
                        ->schema([
                            FileUpload::make('image_path')
                                ->label('Gambar Ilustrasi')
                                ->disk('public')
                                ->visibility('public')
                                ->directory('materials/uploads')
                                ->image()
                                ->required(),
                            Grid::make(3)->schema([
                                TextInput::make('caption')
                                    ->label('Keterangan Gambar')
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
                        ]),
                ]),
        ]);
    }
}
