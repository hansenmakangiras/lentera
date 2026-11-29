<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property bool $export_rekap_nilai_peserta
 * @property bool $notifikasi_jadwal_dan_penilaian
 * @property bool $riwayat_kuis_dan_remedial
 * @property bool $pencarian_materi_stcw_imo
 * @property bool $pengumuman_angkatan
 * @property bool $pemetaan_kompetensi_stcw_imo
 * @property bool $absensi_sesi_diklat
 * @property bool $bank_soal_acak_dan_timer
 * @property bool $reschedule_kalender_otomatis
 * @property bool $status_kelulusan_dan_kesiapan_dokumen
 * @property string $app_timezone
 * @property string $institution_name
 */
final class SystemSetting extends Model
{
    use LogsActivity;

    public const string CACHE_KEY = 'system_settings_singleton';

    public static function get(): self
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): self {
            if (! Schema::hasTable('system_settings')) {
                return new self([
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
                ]);
            }

            return self::query()->firstOrCreate(
                ['id' => 1],
                [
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
                ]
            );
        });
    }

    public static function isFeatureEnabled(string $featureKey, bool $default = true): bool
    {
        $settings = self::get();

        return (bool) ($settings->{$featureKey} ?? $default);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pengaturan_sistem')
            ->logOnly([
                'export_rekap_nilai_peserta',
                'notifikasi_jadwal_dan_penilaian',
                'riwayat_kuis_dan_remedial',
                'pencarian_materi_stcw_imo',
                'pengumuman_angkatan',
                'pemetaan_kompetensi_stcw_imo',
                'absensi_sesi_diklat',
                'bank_soal_acak_dan_timer',
                'reschedule_kalender_otomatis',
                'status_kelulusan_dan_kesiapan_dokumen',
                'app_timezone',
                'institution_name',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Pengaturan sistem & toggle fitur dibuat',
                'updated' => 'Perubahan toggle pengaturan sistem disimpan',
                default => "Pengaturan Sistem ({$eventName})",
            });
    }

    protected static function booted(): void
    {
        self::saved(function (): void {
            Cache::forget(self::CACHE_KEY);
        });

        self::deleted(function (): void {
            Cache::forget(self::CACHE_KEY);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'export_rekap_nilai_peserta' => 'boolean',
            'notifikasi_jadwal_dan_penilaian' => 'boolean',
            'riwayat_kuis_dan_remedial' => 'boolean',
            'pencarian_materi_stcw_imo' => 'boolean',
            'pengumuman_angkatan' => 'boolean',
            'pemetaan_kompetensi_stcw_imo' => 'boolean',
            'absensi_sesi_diklat' => 'boolean',
            'bank_soal_acak_dan_timer' => 'boolean',
            'reschedule_kalender_otomatis' => 'boolean',
            'status_kelulusan_dan_kesiapan_dokumen' => 'boolean',
        ];
    }
}
