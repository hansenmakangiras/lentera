<?php

declare(strict_types=1);

use App\Enums\CohortStatus;
use App\Enums\FacilityType;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\ManageLandingPage;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\LandingPageSetting;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

use function Pest\Livewire\livewire;

it('allows superadmin and admin akademik to access manage landing page and forbids dosen and taruna', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole(UserRole::Superadmin->value);

    $akademik = User::factory()->create();
    $akademik->assignRole(UserRole::AdminAkademik->value);

    $dosen = User::factory()->create();
    $dosen->assignRole(UserRole::Dosen->value);

    $taruna = User::factory()->create();
    $taruna->assignRole(UserRole::Taruna->value);

    $this->actingAs($superadmin)->get('/admin/pengaturan-landing-page')->assertOk();
    $this->actingAs($akademik)->get('/admin/pengaturan-landing-page')->assertOk();
    $this->actingAs($dosen)->get('/admin/pengaturan-landing-page')->assertForbidden();
    $this->actingAs($taruna)->get('/admin/pengaturan-landing-page')->assertForbidden();
});

it('can update static landing page settings from admin panel and reflect immediately on home page', function () {
    $setting = LandingPageSetting::firstOrCreateDefault();
    LandingPageSetting::flushCache();

    // Prime cache before saving
    expect(LandingPageSetting::current()->hero_title_highlight)
        ->toBe('Mercusuar Pembelajaran Digital');

    livewire(ManageLandingPage::class)
        ->assertOk()
        ->fillForm([
            'site_title' => 'LENTERA Barombong — Portal Diklat Resmi',
            'announcement_enabled' => true,
            'announcement_badge' => 'PENGUMUMAN PENTING',
            'announcement_text' => 'Pendaftaran Gelombang XII Telah Dibuka Secara Daring.',
            'hero_title_highlight' => 'Akademi Maritim Terpadu',
            'campus_phone' => '(0411) 999888',
            'campus_email' => 'layanan@poltekpelbarombong.ac.id',
            'certification_steps' => [
                [
                    'title' => 'Pendaftaran Daring',
                    'description' => 'Unggah berkas persyaratan pelaut melalui sistem.',
                    'tag' => 'REGISTRASI ONLINE',
                ],
                [
                    'title' => 'Sertifikasi STCW',
                    'description' => 'Terbit sertifikat resmi terakreditasi Ditjen Hubla.',
                    'tag' => 'STANDAR IMO',
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Pengaturan Landing Page Disimpan');

    expect(Cache::has(LandingPageSetting::CACHE_KEY))->toBeFalse();

    $updated = $setting->fresh();
    expect($updated?->site_title)->toBe('LENTERA Barombong — Portal Diklat Resmi')
        ->and($updated?->hero_title_highlight)->toBe('Akademi Maritim Terpadu')
        ->and($updated?->certification_steps)->toHaveCount(2);

    $this->get('/')
        ->assertOk()
        ->assertSee('LENTERA Barombong — Portal Diklat Resmi')
        ->assertSee('PENGUMUMAN PENTING')
        ->assertSee('Pendaftaran Gelombang XII Telah Dibuka Secara Daring.')
        ->assertSee('Akademi Maritim Terpadu')
        ->assertSee('(0411) 999888')
        ->assertSee('layanan@poltekpelbarombong.ac.id')
        ->assertSee('Pendaftaran Daring')
        ->assertSee('REGISTRASI ONLINE')
        ->assertSee('Sertifikasi STCW');
});

it('can hide announcement bar and reset settings back to defaults', function () {
    livewire(ManageLandingPage::class)
        ->fillForm([
            'announcement_enabled' => false,
            'announcement_text' => 'Teks pengumuman tersembunyi sementara.',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Teks pengumuman tersembunyi sementara.');

    livewire(ManageLandingPage::class)
        ->call('resetToDefaults')
        ->assertNotified('Pengaturan Dipulihkan ke Default');

    expect(LandingPageSetting::current()->announcement_enabled)->toBeTrue()
        ->and(LandingPageSetting::current()->hero_title_highlight)->toBe('Mercusuar Pembelajaran Digital');
});

it('renders dynamic programs, active cohorts, stats, and balanced session types on landing page', function () {
    $activeProgram = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'category' => 'Keselamatan Dasar',
        'stcw_reference' => 'STCW A-VI/1',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    TrainingProgram::query()->create([
        'code' => 'LEGACY',
        'name' => 'Program Nonaktif Lama',
        'category' => 'Arsip',
        'stcw_reference' => 'OLD-STCW',
        'standard_days' => 3,
        'is_active' => false,
    ]);

    $course = Course::query()->create([
        'training_program_id' => $activeProgram->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
    ]);

    $facility = Facility::query()->create([
        'code' => 'FMBS-01',
        'name' => 'Full Mission Bridge Simulator',
        'type' => FacilityType::FullMissionBridgeSimulator,
        'capacity' => 16,
        'is_active' => true,
    ]);

    $cohort = Cohort::query()->create([
        'training_program_id' => $activeProgram->id,
        'code' => 'BST-2026-XI',
        'name' => 'BST Gelombang XI Berjalan',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-09',
        'status' => CohortStatus::Berjalan,
    ]);

    $taruna = User::factory()->create(['name' => 'Taruna Uji Landing']);
    $taruna->assignRole(UserRole::Taruna->value);
    $cohort->tarunas()->attach($taruna->id);

    $dosen = User::factory()->create(['name' => 'Capt. Pengajar Uji']);
    $dosen->assignRole(UserRole::Dosen->value);

    $baseTime = now('Asia/Makassar')->addDay()->setTime(8, 0);

    // Create 8 Teori rows earlier than UjianAkhir to ensure UjianAkhir is not truncated
    for ($i = 1; $i <= 8; $i++) {
        TrainingSchedule::query()->create([
            'cohort_id' => $cohort->id,
            'course_id' => $course->id,
            'dosen_id' => $dosen->id,
            'facility_id' => $facility->id,
            'session_type' => SessionType::Teori,
            'title' => "Sesi Teori {$i}",
            'waktu_mulai' => $baseTime->copy()->addMinutes($i * 15),
            'waktu_selesai' => $baseTime->copy()->addMinutes(($i * 15) + 60),
        ]);
    }

    TrainingSchedule::query()->create([
        'cohort_id' => $cohort->id,
        'course_id' => $course->id,
        'dosen_id' => $dosen->id,
        'facility_id' => $facility->id,
        'session_type' => SessionType::Praktik,
        'title' => 'Praktik Simulator Class-A',
        'waktu_mulai' => $baseTime->copy()->addDays(2),
        'waktu_selesai' => $baseTime->copy()->addDays(2)->addHours(2),
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $cohort->id,
        'course_id' => $course->id,
        'dosen_id' => $dosen->id,
        'facility_id' => $facility->id,
        'session_type' => SessionType::UjianAkhir,
        'title' => 'Evaluasi Ujian Akhir Komprehensif',
        'waktu_mulai' => $baseTime->copy()->addDays(5),
        'waktu_selesai' => $baseTime->copy()->addDays(5)->addHours(2),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Basic Safety Training')
        ->assertDontSee('Program Nonaktif Lama')
        ->assertSee('1 Mapel &bull; 1 Angkatan', false)
        ->assertSee('BST-2026-XI')
        ->assertSee('BST Gelombang XI Berjalan')
        ->assertSee('1 Taruna')
        ->assertSee('Sesi Teori 1')
        ->assertSee('Praktik Simulator Class-A')
        ->assertSee('Evaluasi Ujian Akhir Komprehensif')
        ->assertSee('Capt. Pengajar Uji');
});

it('safely handles missing or corrupted certification step keys without throwing fatal error', function () {
    $setting = LandingPageSetting::firstOrCreateDefault();
    $setting->update([
        'certification_steps' => [
            ['title' => 'Langkah Sebagian'],
            ['invalid_structure' => true],
            'not_even_an_array',
        ],
    ]);
    LandingPageSetting::flushCache();

    $resolved = LandingPageSetting::current()->getResolvedCertificationSteps();

    expect($resolved)->toHaveCount(2)
        ->and($resolved[0]['title'])->toBe('Langkah Sebagian')
        ->and($resolved[0]['tag'])->toBe('')
        ->and($resolved[0]['description'])->toBe('');

    $this->get('/')
        ->assertOk()
        ->assertSee('Langkah Sebagian');
});

it('falls back to past schedules independently per session type when other types have upcoming schedules', function () {
    $program = TrainingProgram::query()->create([
        'code' => 'SCRB',
        'name' => 'Survival Craft and Rescue Boats',
        'category' => 'Keselamatan',
        'stcw_reference' => 'STCW A-VI/2-1',
        'standard_days' => 4,
        'is_active' => true,
    ]);

    $course = Course::query()->create([
        'training_program_id' => $program->id,
        'code' => 'SCRB-01',
        'title' => 'Survival Craft Operations',
    ]);

    $now = now('Asia/Makassar');

    $cohort = Cohort::query()->create([
        'training_program_id' => $program->id,
        'code' => 'SCRB-2026-I',
        'name' => 'SCRB Gelombang I',
        'tanggal_mulai' => $now->copy()->subDays(5),
        'tanggal_selesai' => $now->copy()->addDays(5),
        'status' => CohortStatus::Berjalan,
    ]);

    // Upcoming Teori schedule
    TrainingSchedule::query()->create([
        'cohort_id' => $cohort->id,
        'course_id' => $course->id,
        'session_type' => SessionType::Teori,
        'title' => 'Teori Mendatang Khusus',
        'waktu_mulai' => $now->copy()->addDays(2),
        'waktu_selesai' => $now->copy()->addDays(2)->addHours(2),
    ]);

    // Only past Praktik schedule exists
    TrainingSchedule::query()->create([
        'cohort_id' => $cohort->id,
        'course_id' => $course->id,
        'session_type' => SessionType::Praktik,
        'title' => 'Praktik Lampau Terpelihara',
        'waktu_mulai' => $now->copy()->subDays(3),
        'waktu_selesai' => $now->copy()->subDays(3)->addHours(2),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Teori Mendatang Khusus')
        ->assertSee('Praktik Lampau Terpelihara');
});

it('rejects dangerous javascript URLs and invalid formats in landing page settings', function () {
    livewire(ManageLandingPage::class)
        ->fillForm([
            'announcement_cta_url' => 'javascript:alert(1)',
            'whatsapp_url' => 'javascript:steal()',
        ])
        ->call('save')
        ->assertHasFormErrors([
            'announcement_cta_url',
            'whatsapp_url',
        ]);

    livewire(ManageLandingPage::class)
        ->fillForm([
            'announcement_cta_url' => '#jadwal',
            'whatsapp_url' => 'https://wa.me/62812345678',
        ])
        ->call('save')
        ->assertHasNoFormErrors([
            'announcement_cta_url',
            'whatsapp_url',
        ]);
});

it('allows saving when announcement is disabled without requiring announcement fields', function () {
    livewire(ManageLandingPage::class)
        ->fillForm([
            'announcement_enabled' => false,
            'announcement_badge' => '',
            'announcement_cta_label' => '',
            'announcement_cta_url' => '',
            'announcement_text' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(LandingPageSetting::current()->announcement_enabled)->toBeFalse();
});
