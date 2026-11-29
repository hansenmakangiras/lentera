<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\SystemSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
final class ManageSystemSettings extends Page
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Pengaturan Sistem & Fitur';

    protected static ?string $title = 'Pengaturan Sistem & Toggle Fitur Maritim';

    protected static ?string $slug = 'pengaturan-sistem';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $user->hasRole(UserRole::Superadmin->value)
            || $user->can('kelola_pengaturan_sistem')
            || $user->can('View:ManageSystemSettingsPage');
    }

    public function mount(): void
    {
        $setting = SystemSetting::get();

        $this->form->fill($setting->attributesToArray());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Instansi & Zona Waktu')
                ->description('Konfigurasi nama institusi maritim dan zona waktu operasional diklat pelaut.')
                ->columns(2)
                ->schema([
                    TextInput::make('institution_name')
                        ->label('Nama Institusi Pelayaran')
                        ->required()
                        ->maxLength(255)
                        ->default('Politeknik Pelayaran Barombong'),
                    Select::make('app_timezone')
                        ->label('Zona Waktu Operasional')
                        ->options([
                            'Asia/Makassar' => 'WITA - Asia/Makassar (Poltekpel Barombong)',
                            'Asia/Jakarta' => 'WIB - Asia/Jakarta',
                            'Asia/Jayapura' => 'WIT - Asia/Jayapura',
                        ])
                        ->required()
                        ->default('Asia/Makassar'),
                ]),

            Section::make('Toggle Modul & Fitur Lanjutan LMS (Section 8)')
                ->description('Aktifkan atau nonaktifkan fitur operasional diklat maritim sesuai dengan kesiapan administrasi dan kebijakan akademik.')
                ->columns(2)
                ->schema([
                    Toggle::make('export_rekap_nilai_peserta')
                        ->label('Ekspor Rekap Nilai Kolektif')
                        ->helperText('Mengizinkan ekspor rekapitulasi nilai cohort dalam format Excel dan lembar cetak A4/PDF resmi.')
                        ->default(true),

                    Toggle::make('notifikasi_jadwal_dan_penilaian')
                        ->label('Notifikasi Jadwal & Evaluasi')
                        ->helperText('Mengirim notifikasi sistem saat ada penugasan simulator baru, pengumpulan laporan praktik, atau esai yang perlu dikoreksi.')
                        ->default(true),

                    Toggle::make('riwayat_kuis_dan_remedial')
                        ->label('Riwayat Evaluasi & Remedial')
                        ->helperText('Menyimpan riwayat percobaan kuis/ujian dan mengizinkan mekanisme remedial sesuai passing grade STCW.')
                        ->default(true),

                    Toggle::make('pencarian_materi_stcw_imo')
                        ->label('Pencarian Materi & Ilustrasi Maritim')
                        ->helperText('Menampilkan fitur bilah pencarian cepat materi, ilustrasi, dan diagram teknis STCW di ruang belajar taruna.')
                        ->default(true),

                    Toggle::make('pengumuman_angkatan')
                        ->label('Pengumuman Resmi Angkatan Diklat')
                        ->helperText('Mengizinkan publikasi pengumuman penting/mendesak yang tampil langsung pada dasbor dan ruang belajar taruna.')
                        ->default(true),

                    Toggle::make('pemetaan_kompetensi_stcw_imo')
                        ->label('Pemetaan Standar Kompetensi STCW / IMO')
                        ->helperText('Menghubungkan topik pembelajaran dengan kode kompetensi STCW A-VI/1 dan IMO Model Course.')
                        ->default(true),

                    Toggle::make('absensi_sesi_diklat')
                        ->label('Presensi & Kehadiran Sesi Diklat')
                        ->helperText('Memungkinkan dosen/instruktur mencatat kehadiran taruna pada setiap sesi tatap muka dan simulator.')
                        ->default(true),

                    Toggle::make('bank_soal_acak_dan_timer')
                        ->label('Bank Soal Acak & Timer Ujian')
                        ->helperText('Mengacak urutan butir soal dan opsi jawaban evaluasi serta menerapkan hitung mundur durasi.')
                        ->default(true),

                    Toggle::make('reschedule_kalender_otomatis')
                        ->label('Reschedule & Deteksi Konflik Lab/Simulator')
                        ->helperText('Mendeteksi bentrok jadwal instruktur atau fasilitas simulator navigasi/mesin saat penjadwalan diklat.')
                        ->default(true),

                    Toggle::make('status_kelulusan_dan_kesiapan_dokumen')
                        ->label('Verifikasi Dokumen & Kesiapan Kelulusan')
                        ->helperText('Memantau kelengkapan dokumen administratif taruna (BST, Buku Pelaut, Medis) sebelum penetapan kelulusan.')
                        ->default(true),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Simpan Konfigurasi Sistem')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                        Action::make('reset_defaults')
                            ->label('Aktifkan Semua Fitur (Default)')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalHeading('Aktifkan Seluruh Fitur?')
                            ->modalDescription('Semua 10 toggle fitur sistem akan diaktifkan secara default untuk operasional penuh LENTERA.')
                            ->action('resetToDefaults'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $setting = SystemSetting::get();
        $setting->update($state);

        activity('pengaturan_sistem')
            ->causedBy(auth()->user())
            ->performedOn($setting)
            ->withProperties($state)
            ->log('Pembaruan konfigurasi toggle pengaturan sistem LENTERA.');

        Notification::make()
            ->title('Pengaturan Sistem Berhasil Disimpan')
            ->body('Konfigurasi toggle fitur maritim telah diperbarui dan langsung aktif.')
            ->success()
            ->send();
    }

    public function resetToDefaults(): void
    {
        $defaults = [
            'export_rekap_nilai_peserta' => true,
            'notifikasi_jadwal_dan_penilaian' => true,
            'riwayat_kuis_dan_remedial' => true,
            'pencarian_materi_stcw_imo' => true,
            'pengumuman_angkatan' => true,
            'pemetaan_kompetensi_stcw_imo' => true,
            'absensi_sesi_diklat' => true,
            'bank_soal_acak_dan_timer' => true,
            'reschedule_kalender_otomatis' => true,
            'status_kelulusan_dan_kesiapan_dokumen' => true,
            'app_timezone' => 'Asia/Makassar',
            'institution_name' => 'Politeknik Pelayaran Barombong',
        ];

        $setting = SystemSetting::get();
        $setting->update($defaults);

        activity('pengaturan_sistem')
            ->causedBy(auth()->user())
            ->performedOn($setting)
            ->withProperties($defaults)
            ->log('Reset seluruh konfigurasi toggle pengaturan sistem ke default.');

        $this->form->fill($setting->fresh()?->attributesToArray() ?? $defaults);

        Notification::make()
            ->title('Pengaturan Dikembalikan ke Default')
            ->body('Seluruh fitur sistem LENTERA telah diaktifkan kembali.')
            ->info()
            ->send();
    }
}
