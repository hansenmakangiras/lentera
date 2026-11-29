<?php

declare(strict_types=1);

namespace App\Filament\Resources\TarunaDocumentChecklists\Schemas;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class TarunaDocumentChecklistForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Verifikasi Dokumen Administratif Taruna')
                ->description('Pemeriksaan keabsahan berkas kelayakan pendaftaran dan penerbitan sertifikat kompetensi DKP.')
                ->columns(2)
                ->schema([
                    Select::make('cohort_id')
                        ->label('Angkatan Diklat')
                        ->relationship('cohort', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('user_id')
                        ->label('Taruna / Peserta Diklat')
                        ->relationship(
                            'taruna',
                            'name',
                            fn (Builder $query): Builder => $query->whereHas('roles', fn (Builder $rq): Builder => $rq->where('name', UserRole::Taruna->value)),
                        )
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('document_name')
                        ->label('Jenis Dokumen Persyaratan')
                        ->options([
                            'KTP / Identitas Diri' => 'KTP / Identitas Diri (WNI/WNA)',
                            'Ijazah Pendidikan Terakhir' => 'Ijazah Pendidikan Terakhir',
                            'Surat Keterangan Sehat & Bebas Buta Warna (MCU)' => 'Surat Keterangan Sehat & Bebas Buta Warna (MCU)',
                            'SKCK Kepolisian' => 'Surat Keterangan Catatan Kepolisian (SKCK)',
                            'Buku Pelaut (Seaman Book)' => 'Buku Pelaut (Seaman Book)',
                            'Pas Foto Resmi Maritim' => 'Pas Foto Resmi Seragam Pelayaran',
                        ])
                        ->required(),

                    FileUpload::make('file_path')
                        ->label('Unggahan Berkas Dokumen (Opsional)')
                        ->disk('local')
                        ->directory('taruna_documents')
                        ->nullable(),

                    Toggle::make('is_verified')
                        ->label('Status Terverifikasi (Absah)')
                        ->helperText('Centang jika dokumen telah diperiksa dan dinyatakan memenuhi syarat regulasi Ditjen Hubla.')
                        ->default(false)
                        ->live()
                        ->afterStateUpdated(function (Set $set, mixed $state): void {
                            if ($state) {
                                $set('verified_at', CarbonImmutable::now('Asia/Makassar')->toDateTimeString());
                                $set('verified_by', auth()->id());
                            } else {
                                $set('verified_at', null);
                                $set('verified_by', null);
                            }
                        }),

                    DateTimePicker::make('verified_at')
                        ->label('Waktu Verifikasi (WITA)')
                        ->disabled()
                        ->dehydrated(),

                    Textarea::make('notes')
                        ->label('Catatan Petugas Verifikator')
                        ->placeholder('Contoh: Berkas asli telah ditunjukkan dan absah.')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
