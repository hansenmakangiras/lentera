<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\LandingPageSetting;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
final class ManageLandingPage extends Page
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Kelola Landing Page';

    protected static ?string $title = 'Kelola Konten Statis Landing Page';

    protected static ?string $slug = 'pengaturan-landing-page';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value]);
    }

    public function mount(): void
    {
        $setting = LandingPageSetting::firstOrCreateDefault();

        $this->form->fill($setting->attributesToArray());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Pengaturan Konten Statis Landing Page')
                ->persistTabInQueryString()
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Header & Pengumuman')
                        ->icon(Heroicon::OutlinedMegaphone)
                        ->schema([
                            Section::make('Identitas Halaman & Pita Pengumuman')
                                ->description('Mengatur judul tab browser dan pita pengumuman regulasi di bagian atas halaman depan. Data jumlah diklat, angkatan aktif, dan jadwal WITA tetap terhubung otomatis dengan basis data.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('site_title')
                                        ->label('Judul Halaman (Browser Title)')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpanFull(),
                                    Toggle::make('announcement_enabled')
                                        ->label('Tampilkan Pita Pengumuman Atas')
                                        ->default(true)
                                        ->live()
                                        ->columnSpanFull(),
                                    TextInput::make('announcement_badge')
                                        ->label('Label Lencana Pengumuman')
                                        ->required(fn (Get $get): bool => (bool) $get('announcement_enabled'))
                                        ->maxLength(60),
                                    TextInput::make('announcement_cta_label')
                                        ->label('Teks Tombol Tautan')
                                        ->required(fn (Get $get): bool => (bool) $get('announcement_enabled'))
                                        ->maxLength(60),
                                    TextInput::make('announcement_cta_url')
                                        ->label('URL Tujuan Pengumuman')
                                        ->helperText('Dapat berupa anchor (contoh: #jadwal), rute lokal (contoh: /taruna), atau URL https:// lengkap.')
                                        ->required(fn (Get $get): bool => (bool) $get('announcement_enabled'))
                                        ->maxLength(255)
                                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                            if (! is_string($value) || mb_trim($value) === '') {
                                                return;
                                            }

                                            $trimmed = mb_trim($value);

                                            if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, '/')) {
                                                return;
                                            }

                                            if (filter_var($trimmed, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $trimmed)) {
                                                return;
                                            }

                                            $fail('URL Pengumuman harus berupa URL valid (https:// atau http://), rute lokal (/...), atau anchor (#...).');
                                        })
                                        ->columnSpanFull(),
                                    Textarea::make('announcement_text')
                                        ->label('Isi Teks Pengumuman')
                                        ->required(fn (Get $get): bool => (bool) $get('announcement_enabled'))
                                        ->rows(3)
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('Hero & Kartu Simulator')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->schema([
                            Section::make('Tajuk Utama (Hero Section)')
                                ->columns(3)
                                ->schema([
                                    TextInput::make('hero_badge_text')
                                        ->label('Lencana Atas Hero')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpanFull(),
                                    TextInput::make('hero_title_prefix')
                                        ->label('Awalan Judul')
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('hero_title_highlight')
                                        ->label('Sorotan Judul (Highlight)')
                                        ->required()
                                        ->maxLength(150),
                                    TextInput::make('hero_title_suffix')
                                        ->label('Akhiran Judul')
                                        ->required()
                                        ->maxLength(150),
                                    Textarea::make('hero_description')
                                        ->label('Deskripsi Hero')
                                        ->helperText('Gunakan token {program_count} untuk menyisipkan jumlah program diklat aktif secara dinamis dari basis data.')
                                        ->required()
                                        ->rows(3)
                                        ->columnSpanFull(),
                                    TextInput::make('hero_cta_primary_label')
                                        ->label('Teks Tombol Utama (Tamu)')
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('hero_cta_secondary_label')
                                        ->label('Teks Tombol Sekunder')
                                        ->required()
                                        ->maxLength(100)
                                        ->columnSpan(2),
                                    FileUpload::make('hero_background_image')
                                        ->label('Gambar Latar Hero (Opsional)')
                                        ->helperText('Kosongkan untuk tetap memakai foto udara Kampus Poltekpel Barombong bawaan. Maksimum 5MB (JPG, PNG, WebP).')
                                        ->disk('public')
                                        ->directory('landing')
                                        ->visibility('public')
                                        ->image()
                                        ->maxSize(5120)
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Kartu Simulator & Telemetri Kampus')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('hero_card_header')
                                        ->label('Tajuk Kartu Simulator')
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('hero_card_badge')
                                        ->label('Lencana Foto Simulator')
                                        ->required()
                                        ->maxLength(150),
                                    TextInput::make('hero_card_title')
                                        ->label('Judul Overlay Foto')
                                        ->required()
                                        ->maxLength(150),
                                    TextInput::make('hero_card_subtitle')
                                        ->label('Subjudul Overlay Foto')
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('hero_server_title')
                                        ->label('Judul Status Server')
                                        ->required()
                                        ->maxLength(120),
                                    TextInput::make('hero_server_subtitle')
                                        ->label('Keterangan Status Server')
                                        ->required()
                                        ->maxLength(200),
                                    FileUpload::make('hero_card_image')
                                        ->label('Foto Kartu Simulator (Opsional)')
                                        ->helperText('Kosongkan untuk tetap memakai foto Taruna Simulator bawaan. Maksimum 5MB (JPG, PNG, WebP).')
                                        ->disk('public')
                                        ->directory('landing')
                                        ->visibility('public')
                                        ->image()
                                        ->maxSize(5120)
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('Bagian & Alur Sertifikasi')
                        ->icon(Heroicon::OutlinedQueueList)
                        ->schema([
                            Section::make('Tajuk Bagian Portal Layanan')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('portals_eyebrow')
                                        ->label('Label Atas (Eyebrow)')
                                        ->required()
                                        ->maxLength(120),
                                    TextInput::make('portals_title')
                                        ->label('Judul Bagian Portal')
                                        ->required()
                                        ->maxLength(180),
                                    Textarea::make('portals_subtitle')
                                        ->label('Subjudul Bagian Portal')
                                        ->required()
                                        ->rows(2)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Tajuk Bagian Katalog Program DKP')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('catalog_eyebrow')
                                        ->label('Label Atas (Eyebrow)')
                                        ->required()
                                        ->maxLength(120),
                                    TextInput::make('catalog_title')
                                        ->label('Judul Bagian Katalog')
                                        ->helperText('Jumlah program diklat aktif ditampilkan otomatis sebelum judul bagian ini.')
                                        ->required()
                                        ->maxLength(180),
                                    Textarea::make('catalog_subtitle')
                                        ->label('Subjudul Bagian Katalog')
                                        ->required()
                                        ->rows(2)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Tajuk Bagian Jadwal Diklat (WITA)')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('schedule_eyebrow')
                                        ->label('Label Atas (Eyebrow)')
                                        ->required()
                                        ->maxLength(150),
                                    TextInput::make('schedule_title')
                                        ->label('Judul Bagian Jadwal')
                                        ->required()
                                        ->maxLength(180),
                                    Textarea::make('schedule_subtitle')
                                        ->label('Subjudul Bagian Jadwal')
                                        ->required()
                                        ->rows(2)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Alur Perjalanan Sertifikasi DKP')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('steps_eyebrow')
                                        ->label('Label Atas (Eyebrow)')
                                        ->required()
                                        ->maxLength(120),
                                    TextInput::make('steps_title')
                                        ->label('Judul Bagian Alur')
                                        ->required()
                                        ->maxLength(180),
                                    Textarea::make('steps_subtitle')
                                        ->label('Subjudul Bagian Alur')
                                        ->required()
                                        ->rows(2)
                                        ->columnSpanFull(),
                                    Repeater::make('certification_steps')
                                        ->label('Tahapan Alur Sertifikasi')
                                        ->defaultItems(4)
                                        ->minItems(1)
                                        ->maxItems(6)
                                        ->collapsible()
                                        ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? (string) $state['title'] : null)
                                        ->columnSpanFull()
                                        ->schema([
                                            Grid::make(2)->schema([
                                                TextInput::make('title')
                                                    ->label('Judul Tahap')
                                                    ->required()
                                                    ->maxLength(120),
                                                TextInput::make('tag')
                                                    ->label('Tag Kepatuhan / Lokasi')
                                                    ->required()
                                                    ->maxLength(120),
                                                Textarea::make('description')
                                                    ->label('Deskripsi Tahap')
                                                    ->required()
                                                    ->rows(2)
                                                    ->columnSpanFull(),
                                            ]),
                                        ]),
                                ]),
                        ]),

                    Tab::make('Footer & Kontak Kampus')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->schema([
                            Section::make('Informasi Institusi & Layanan Helpdesk')
                                ->columns(2)
                                ->schema([
                                    Textarea::make('footer_description')
                                        ->label('Deskripsi Institusi Footer')
                                        ->required()
                                        ->rows(3)
                                        ->columnSpanFull(),
                                    TextInput::make('footer_compliance_note')
                                        ->label('Catatan Kepatuhan Footer')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpanFull(),
                                    Textarea::make('campus_address')
                                        ->label('Alamat Kampus')
                                        ->required()
                                        ->rows(3)
                                        ->columnSpanFull(),
                                    TextInput::make('campus_phone')
                                        ->label('Telepon Kampus')
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('campus_email')
                                        ->label('Email Resmi Diklat')
                                        ->email()
                                        ->required()
                                        ->maxLength(150),
                                    TextInput::make('whatsapp_label')
                                        ->label('Label Tombol Helpdesk')
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('whatsapp_url')
                                        ->label('URL Helpdesk / WhatsApp')
                                        ->helperText('Contoh: https://wa.me/62411880133 atau tautan layanan daring resmi.')
                                        ->required()
                                        ->maxLength(255)
                                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                            if (! is_string($value) || mb_trim($value) === '') {
                                                return;
                                            }

                                            $trimmed = mb_trim($value);

                                            if (filter_var($trimmed, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $trimmed)) {
                                                return;
                                            }

                                            $fail('URL WhatsApp/Helpdesk harus berupa URL lengkap yang valid (diawali https:// atau http://).');
                                        }),
                                    TextInput::make('footer_copyright')
                                        ->label('Teks Hak Cipta (tanpa tahun)')
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('footer_legal_note')
                                        ->label('Catatan Akreditasi & Zona Waktu')
                                        ->required()
                                        ->maxLength(255),
                                ]),
                        ]),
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
                            ->label('Simpan Pengaturan')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                        Action::make('reset_defaults')
                            ->label('Pulihkan Default')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalHeading('Pulihkan Pengaturan Default?')
                            ->modalDescription('Seluruh teks dan gambar kustom landing page akan dikembalikan ke konfigurasi standar Poltekpel Barombong.')
                            ->action('resetToDefaults'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $setting = LandingPageSetting::firstOrCreateDefault();
        $setting->update($state);
        LandingPageSetting::flushCache();

        Notification::make()
            ->title('Pengaturan Landing Page Disimpan')
            ->body('Perubahan konten statis landing page telah disimpan dan diterapkan secara langsung.')
            ->success()
            ->send();
    }

    public function resetToDefaults(): void
    {
        $defaults = LandingPageSetting::defaultAttributes();

        $setting = LandingPageSetting::firstOrCreateDefault();
        $setting->update($defaults);
        LandingPageSetting::flushCache();

        $this->form->fill($setting->fresh()?->attributesToArray() ?? $defaults);

        Notification::make()
            ->title('Pengaturan Dipulihkan ke Default')
            ->body('Seluruh konten statis landing page telah dikembalikan ke pengaturan standar.')
            ->info()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_landing_page')
                ->label('Lihat Landing Page')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('home'))
                ->openUrlInNewTab(),
        ];
    }
}
