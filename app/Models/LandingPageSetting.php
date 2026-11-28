<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $site_title
 * @property bool $announcement_enabled
 * @property string $announcement_badge
 * @property string $announcement_text
 * @property string $announcement_cta_label
 * @property string $announcement_cta_url
 * @property string $hero_badge_text
 * @property string $hero_title_prefix
 * @property string $hero_title_highlight
 * @property string $hero_title_suffix
 * @property string $hero_description
 * @property string $hero_cta_primary_label
 * @property string $hero_cta_secondary_label
 * @property string|null $hero_background_image
 * @property string $hero_card_header
 * @property string|null $hero_card_image
 * @property string $hero_card_badge
 * @property string $hero_card_title
 * @property string $hero_card_subtitle
 * @property string $hero_server_title
 * @property string $hero_server_subtitle
 * @property string $portals_eyebrow
 * @property string $portals_title
 * @property string $portals_subtitle
 * @property string $catalog_eyebrow
 * @property string $catalog_title
 * @property string $catalog_subtitle
 * @property string $schedule_eyebrow
 * @property string $schedule_title
 * @property string $schedule_subtitle
 * @property string $steps_eyebrow
 * @property string $steps_title
 * @property string $steps_subtitle
 * @property array<int, mixed>|null $certification_steps
 * @property string $footer_description
 * @property string $footer_compliance_note
 * @property string $campus_address
 * @property string $campus_phone
 * @property string $campus_email
 * @property string $whatsapp_url
 * @property string $whatsapp_label
 * @property string $footer_copyright
 * @property string $footer_legal_note
 */
final class LandingPageSetting extends Model
{
    use LogsActivity;

    public const string CACHE_KEY = 'landing_page_setting:current';

    public static function current(): self
    {
        /** @var self $setting */
        $setting = Cache::rememberForever(self::CACHE_KEY, function (): self {
            if (! Schema::hasTable('landing_page_settings')) {
                return new self(self::defaultAttributes());
            }

            return self::query()->first() ?? new self(self::defaultAttributes());
        });

        return $setting;
    }

    public static function firstOrCreateDefault(): self
    {
        $existing = self::query()->first();

        if ($existing !== null) {
            return $existing;
        }

        return self::query()->create(self::defaultAttributes());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<array{title: string, description: string, tag: string}>
     */
    public static function defaultCertificationSteps(): array
    {
        return [
            [
                'title' => 'Verifikasi Pelaut',
                'description' => 'Registrasi identitas, input Seafarer Code (NIT/KTP), serta penugasan ke angkatan diklat Non-Revalidasi.',
                'tag' => 'PORTAL SEAFARER HUBLA',
            ],
            [
                'title' => 'Modul LENTERA LMS',
                'description' => 'Mempelajari bahan ajar IMO Model Course, galeri teknis pelaut, panduan praktik, serta pengerjaan kuis CBT.',
                'tag' => 'SINKRONISASI LMS 24/7',
            ],
            [
                'title' => 'Praktik & Simulator',
                'description' => 'Pelatihan fisik di Kampus Poltekpel Barombong: Simulator Class-A, Survival Pool Davit, dan unggah laporan praktik.',
                'tag' => 'KAMPUS BAROMBONG, MAKASSAR',
            ],
            [
                'title' => 'Yudisium & Transkrip',
                'description' => 'Penyelesaian Ujian Akhir, akumulasi nilai bobot dinamis per mata pelajaran, serta cetak Berita Acara & Logbook resmi.',
                'tag' => 'STANDAR RESMI STCW 1978',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'site_title' => 'LENTERA — Politeknik Pelayaran Barombong',
            'announcement_enabled' => true,
            'announcement_badge' => 'Pengumuman',
            'announcement_text' => 'Sistem LENTERA secara ketat mengelola Diklat Pembentukan & Peningkatan (Non-Revalidasi) — Akreditasi Ditjen Hubla & Kepatuhan Penuh STCW 1978 Res. MSC.560(108).',
            'announcement_cta_label' => 'Lihat Jadwal',
            'announcement_cta_url' => '#jadwal',
            'hero_badge_text' => 'Layanan Edukasi & Terapan Pelaut • Poltekpel Barombong',
            'hero_title_prefix' => 'LENTERA :',
            'hero_title_highlight' => 'Mercusuar Pembelajaran Digital',
            'hero_title_suffix' => 'Pelaut Masa Depan',
            'hero_description' => 'Portal resmi pembelajaran mandiri, penugasan terapan, dan evaluasi kompetensi untuk {program_count} Program Diklat Keterampilan Pelaut (DKP) Pembentukan & Peningkatan (Non-Revalidasi) berstandar IMO Model Courses dengan pembukaan modul otomatis zona waktu setempat.',
            'hero_cta_primary_label' => 'Masuk ke Panel Taruna',
            'hero_cta_secondary_label' => 'Lihat Jadwal Diklat (WITA)',
            'hero_background_image' => null,
            'hero_card_header' => 'Taruna Diklat DKP',
            'hero_card_image' => null,
            'hero_card_badge' => 'Simulasi Anjungan Terpadu Class-A',
            'hero_card_title' => 'Praktikum ECDIS & Olah Gerak Kapal',
            'hero_card_subtitle' => 'Laboratorium Simulator Terpadu Kampus Poltekpel Barombong',
            'hero_server_title' => 'Server SimDiklat Barombong',
            'hero_server_subtitle' => 'Sinkronisasi PUKP-08 & Jadwal WITA Aktif',
            'portals_eyebrow' => 'Akses Multi-Peran Terpadu',
            'portals_title' => 'Portal Layanan Digital LENTERA',
            'portals_subtitle' => 'Pilih portal masuk sesuai dengan peran akademik Anda di Politeknik Pelayaran Barombong.',
            'catalog_eyebrow' => 'Kompetensi Sertifikasi IMO',
            'catalog_title' => 'Program Diklat Keterampilan Pelaut (DKP)',
            'catalog_subtitle' => 'Modul kurikulum standar Ditjen Perhubungan Laut (Non-Revalidasi) dengan kombinasi pembelajaran mandiri digital dan simulasi praktikum terpadu.',
            'schedule_eyebrow' => 'Waktu Indonesia Tengah (WITA, UTC+8) • Kampus Barombong',
            'schedule_title' => 'Jadwal Pelaksanaan Diklat',
            'schedule_subtitle' => 'Jadwal resmi sesi teori kelas, latihan simulator, dan evaluasi akhir di Kampus Poltekpel Barombong.',
            'steps_eyebrow' => 'SOP Akademik Maritim',
            'steps_title' => 'Alur Perjalanan Sertifikasi DKP',
            'steps_subtitle' => 'Tahapan terstruktur menuju kompetensi kelautan resmi yang diakui Ditjen Hubla dan IMO White List.',
            'certification_steps' => self::defaultCertificationSteps(),
            'footer_description' => 'Badan Pengembangan Sumber Daya Manusia Perhubungan (BPSDMP) • Kementerian Perhubungan Republik Indonesia. Lembaga diklat maritim pencetak pelaut tangguh, berakhlak, dan berdaya saing global.',
            'footer_compliance_note' => 'Khusus Diklat Keterampilan Pelaut (DKP) Non-Revalidasi',
            'campus_address' => "Jl. Permandian Alam No. 1 Barombong,\nKec. Tamalate, Kota Makassar,\nSulawesi Selatan 90225 — Indonesia",
            'campus_phone' => '(0411) 880133 / 880134',
            'campus_email' => 'diklat@poltekpelbarombong.ac.id',
            'whatsapp_url' => 'https://wa.me/62411880133',
            'whatsapp_label' => 'Helpdesk CS Maritim',
            'footer_copyright' => 'LENTERA • Politeknik Pelayaran Barombong. Hak Cipta Dilindungi Undang-Undang.',
            'footer_legal_note' => 'Accredited STCW 1978 Res. MSC.560(108) • Zona Waktu WITA (Makassar)',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pengaturan_sistem')
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Pengaturan landing page dibuat',
                'updated' => 'Pengaturan landing page diperbarui',
                'deleted' => 'Pengaturan landing page dihapus',
                default => "Pengaturan landing page ({$eventName})",
            });
    }

    public function getHeroBackgroundUrl(): string
    {
        if (filled($this->hero_background_image)) {
            return Storage::disk('public')->url($this->hero_background_image);
        }

        return asset('images/landing/hero-campus.png');
    }

    public function getHeroCardImageUrl(): string
    {
        if (filled($this->hero_card_image)) {
            return Storage::disk('public')->url($this->hero_card_image);
        }

        return asset('images/landing/hero-cadet.png');
    }

    /**
     * @return list<array{title: string, description: string, tag: string}>
     */
    public function getResolvedCertificationSteps(): array
    {
        $steps = $this->certification_steps;

        if (! is_array($steps) || $steps === []) {
            return self::defaultCertificationSteps();
        }

        $resolved = [];

        foreach ($steps as $step) {
            if (! is_array($step)) {
                continue;
            }

            $resolved[] = [
                'title' => (string) ($step['title'] ?? ''),
                'description' => (string) ($step['description'] ?? ''),
                'tag' => (string) ($step['tag'] ?? ''),
            ];
        }

        return $resolved !== [] ? $resolved : self::defaultCertificationSteps();
    }

    protected static function booted(): void
    {
        self::saved(static function (): void {
            self::flushCache();
        });

        self::deleted(static function (): void {
            self::flushCache();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'announcement_enabled' => 'boolean',
            'certification_steps' => 'array',
        ];
    }
}
