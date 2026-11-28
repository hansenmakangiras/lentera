<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\FacilityType;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\CalendarImportBatch;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\FinalExam;
use App\Models\Holiday;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use App\Services\CalendarImportService;
use App\Services\ScheduleConflictService;
use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

beforeEach(function () {
    $this->importService = app(CalendarImportService::class);

    $this->bst = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'stcw_reference' => 'Section A-VI/1',
        'imo_model_course' => '1.19',
        'standard_days' => 10,
        'is_active' => true,
    ]);

    $this->aff = TrainingProgram::query()->create([
        'code' => 'AFF',
        'name' => 'Advanced Fire Fighting',
        'stcw_reference' => 'Section A-VI/3',
        'imo_model_course' => '2.03',
        'standard_days' => 5,
        'is_active' => true,
    ]);

    $this->courseBst = Course::query()->create([
        'training_program_id' => $this->bst->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
    ]);

    $this->topic = Topic::query()->create([
        'course_id' => $this->courseBst->id,
        'code' => 'T1',
        'title' => 'Bab I: Keselamatan',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.1',
        'title' => '1.1 Pengenalan Alat Keselamatan',
        'sort_order' => 1,
    ]);

    $this->facility = Facility::query()->create([
        'code' => 'RKL-01',
        'name' => 'Ruang Teori 101',
        'type' => FacilityType::RuangKelas,
        'capacity' => 30,
        'is_active' => true,
    ]);

    $this->dosen = User::factory()->create([
        'email' => 'dosen.pst@lentera.poltekpelbarombong.ac.id',
    ]);
    $this->dosen->assignRole(UserRole::Dosen->value);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Superadmin->value);
});

test('it stages excel file and automatically excludes revalidation rows', function () {
    $filePath = storage_path('app/private/test_import_staging.xlsx');
    $dir = dirname($filePath);
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $writer = new Writer;
    $writer->openToFile($filePath);
    $writer->addRow(Row::fromValues([
        'kode_diklat',
        'nama_angkatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'email_dosen',
        'kode_fasilitas',
    ]));

    // Valid BST
    $writer->addRow(Row::fromValues([
        'BST',
        'Angkatan BST Valid Des 2026',
        '2026-12-07',
        '2026-12-16',
        $this->dosen->email,
        $this->facility->code,
    ]));

    // Revalidation row (MUST BE EXCLUDED)
    $writer->addRow(Row::fromValues([
        'REVALIDASI BST',
        'Pembaruan Sertifikat BST Gel 1',
        '2026-12-07',
        '2026-12-09',
        $this->dosen->email,
        $this->facility->code,
    ]));

    $writer->close();

    $batch = $this->importService->stageFromXlsx($filePath, 'test_import_staging.xlsx', $this->admin);

    expect($batch)->toBeInstanceOf(CalendarImportBatch::class)
        ->and($batch->total_rows)->toBe(2)
        ->and($batch->valid_rows)->toBe(1)
        ->and($batch->filtered_revalidasi_rows)->toBe(1);

    $rows = $batch->rows()->orderBy('row_number')->get();
    expect($rows->first()->status)->toBe('valid')
        ->and($rows->last()->status)->toBe('filtered_revalidasi')
        ->and($rows->last()->messages[0])->toContain('Diabaikan otomatis');
});

test('it confirms valid staging batch, auto-schedules final exam, and rejects double confirm', function () {
    FinalExam::query()->create([
        'course_id' => $this->courseBst->id,
        'title' => 'Ujian Akhir BST-01',
        'passing_grade' => 70.0,
        'pg_weight' => 50,
        'essay_weight' => 50,
        'practice_weight' => 0,
        'has_practice_component' => false,
        'is_published' => true,
    ]);

    $filePath = storage_path('app/private/test_import_confirm.xlsx');
    $writer = new Writer;
    $writer->openToFile($filePath);
    $writer->addRow(Row::fromValues([
        'kode_diklat',
        'nama_angkatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'email_dosen',
        'kode_fasilitas',
    ]));

    $writer->addRow(Row::fromValues([
        'BST',
        'Angkatan BST Terkonfirmasi Des 2026',
        '2026-12-07',
        '2026-12-16',
        $this->dosen->email,
        $this->facility->code,
    ]));
    $writer->close();

    $batch = $this->importService->stageFromXlsx($filePath, 'test_import_confirm.xlsx', $this->admin);

    $schedulesCount = $this->importService->confirmBatch($batch, $this->admin);

    expect($schedulesCount)->toBe(2)
        ->and($batch->refresh()->status)->toBe('confirmed');

    $examSchedule = TrainingSchedule::query()
        ->where('course_id', $this->courseBst->id)
        ->where('session_type', SessionType::UjianAkhir)
        ->first();

    expect($examSchedule)->not->toBeNull()
        ->and($examSchedule->unlock_at)->not->toBeNull();

    expect(fn () => $this->importService->confirmBatch($batch, $this->admin))
        ->toThrow(RuntimeException::class);
});

test('it flags daily slot overflow over 4 sessions as conflict and blocks confirming batch with zero valid rows', function () {
    foreach (range(2, 5) as $idx) {
        SubTopic::query()->create([
            'topic_id' => $this->topic->id,
            'code' => "ST1.{$idx}",
            'title' => "SubTopik 1.{$idx}",
            'sort_order' => $idx,
        ]);
    }

    $filePath = storage_path('app/private/test_import_overflow.xlsx');
    $writer = new Writer;
    $writer->openToFile($filePath);
    $writer->addRow(Row::fromValues([
        'kode_diklat',
        'nama_angkatan',
        'tanggal_mulai',
        'tanggal_selesai',
        'email_dosen',
        'kode_fasilitas',
    ]));

    // 5 sub-topics squeezed into 1 single working day -> exceeds 4 slots/day
    $writer->addRow(Row::fromValues([
        'BST',
        'Angkatan BST Padat',
        '2026-12-07',
        '2026-12-07',
        $this->dosen->email,
        $this->facility->code,
    ]));
    $writer->close();

    $batch = $this->importService->stageFromXlsx($filePath, 'test_import_overflow.xlsx', $this->admin);

    expect($batch->valid_rows)->toBe(0)
        ->and($batch->conflict_rows)->toBe(1)
        ->and($batch->rows->first()->status)->toBe('conflict')
        ->and($batch->rows->first()->status_message)->toContain('Kapasitas slot harian');

    expect(fn () => $this->importService->confirmBatch($batch, $this->admin))
        ->toThrow(RuntimeException::class);
});

test('schedule conflict service detects cohort overlap, sunday, holiday, and inactive facility', function () {
    $conflictService = app(ScheduleConflictService::class);

    $inactiveFacility = Facility::query()->create([
        'code' => 'RKL-99',
        'name' => 'Ruang Perbaikan',
        'type' => FacilityType::RuangKelas,
        'capacity' => 20,
        'is_active' => false,
    ]);

    Holiday::query()->create([
        'date' => '2026-12-25',
        'name' => 'Hari Natal',
        'is_national_holiday' => true,
    ]);

    $cohort = Cohort::query()->create([
        'training_program_id' => $this->bst->id,
        'code' => 'BST-COHORT-CONF',
        'name' => 'BST Conflict Cohort',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-30',
        'status' => CohortStatus::Berjalan,
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $cohort->id,
        'course_id' => $this->courseBst->id,
        'dosen_id' => $this->dosen->id,
        'facility_id' => $this->facility->id,
        'waktu_mulai' => '2026-12-07 08:00:00',
        'waktu_selesai' => '2026-12-07 10:00:00',
        'unlock_at' => '2026-12-07 08:00:00',
    ]);

    // Same cohort overlap (even with different dosen/facility)
    $cohortOverlap = $conflictService->checkConflict(
        CarbonImmutable::parse('2026-12-07 09:00:00', 'Asia/Makassar'),
        CarbonImmutable::parse('2026-12-07 11:00:00', 'Asia/Makassar'),
        null,
        null,
        null,
        $cohort->id,
        true
    );

    expect($cohortOverlap['has_conflict'])->toBeTrue()
        ->and($cohortOverlap['cohort_conflict'])->not->toBeNull();

    // Sunday in WITA (2026-12-06 is Sunday)
    $sundayCheck = $conflictService->checkConflict(
        CarbonImmutable::parse('2026-12-06 08:00:00', 'Asia/Makassar'),
        CarbonImmutable::parse('2026-12-06 10:00:00', 'Asia/Makassar'),
        $this->facility->id,
        null,
        null,
        null,
        true
    );

    expect($sundayCheck['has_conflict'])->toBeTrue()
        ->and(implode(' ', $sundayCheck['messages']))->toContain('Minggu');

    // Holiday & inactive facility (2026-12-25 is Friday, Holiday)
    $holidayAndInactive = $conflictService->checkConflict(
        CarbonImmutable::parse('2026-12-25 08:00:00', 'Asia/Makassar'),
        CarbonImmutable::parse('2026-12-25 10:00:00', 'Asia/Makassar'),
        $inactiveFacility->id,
        null,
        null,
        null,
        true
    );

    expect($holidayAndInactive['has_conflict'])->toBeTrue()
        ->and(implode(' ', $holidayAndInactive['messages']))->toContain('Hari Natal')
        ->and(implode(' ', $holidayAndInactive['messages']))->toContain('nonaktif');

    // Invalid time range: end <= start
    $reversedTime = $conflictService->checkConflict(
        CarbonImmutable::parse('2026-12-07 10:00:00', 'Asia/Makassar'),
        CarbonImmutable::parse('2026-12-07 08:00:00', 'Asia/Makassar'),
        $this->facility->id,
        $this->dosen->id,
    );

    expect($reversedTime['has_conflict'])->toBeTrue()
        ->and(implode(' ', $reversedTime['messages']))->toContain('Waktu selesai harus lebih besar');
});

test('it preserves distinct teori and praktik schedules for the same subtopic upon batch confirmation', function () {
    $batch = CalendarImportBatch::query()->create([
        'uploaded_by' => $this->admin->id,
        'original_filename' => 'multi_session_test.xlsx',
        'total_rows' => 1,
        'valid_rows' => 1,
        'status' => 'staging',
    ]);

    $batch->rows()->create([
        'row_number' => 2,
        'kode_diklat' => 'BST',
        'nama_angkatan' => 'Angkatan Multi Sesi BST',
        'tanggal_mulai' => '2026-12-07',
        'tanggal_selesai' => '2026-12-16',
        'email_dosen' => $this->dosen->email,
        'kode_fasilitas' => $this->facility->code,
        'training_program_id' => $this->bst->id,
        'facility_id' => $this->facility->id,
        'dosen_id' => $this->dosen->id,
        'status' => 'valid',
        'status_message' => null,
        'generated_schedules' => [
            [
                'course_id' => $this->courseBst->id,
                'topic_id' => $this->topic->id,
                'sub_topic_id' => $this->subTopic->id,
                'sub_topic_code' => $this->subTopic->code,
                'sub_topic_title' => $this->subTopic->title,
                'session_type' => SessionType::Teori->value,
                'title' => "{$this->subTopic->code} — Teori",
                'waktu_mulai' => '2026-12-07 08:00:00',
                'waktu_selesai' => '2026-12-07 10:00:00',
                'unlock_at' => '2026-12-07 08:00:00',
            ],
            [
                'course_id' => $this->courseBst->id,
                'topic_id' => $this->topic->id,
                'sub_topic_id' => $this->subTopic->id,
                'sub_topic_code' => $this->subTopic->code,
                'sub_topic_title' => $this->subTopic->title,
                'session_type' => SessionType::Praktik->value,
                'title' => "{$this->subTopic->code} — Praktik",
                'waktu_mulai' => '2026-12-07 10:15:00',
                'waktu_selesai' => '2026-12-07 12:15:00',
                'unlock_at' => '2026-12-07 10:15:00',
            ],
        ],
    ]);

    $confirmedCount = $this->importService->confirmBatch($batch, $this->admin);

    expect($confirmedCount)->toBe(2);

    $schedules = TrainingSchedule::query()->where('sub_topic_id', $this->subTopic->id)->get();
    expect($schedules)->toHaveCount(2)
        ->and($schedules->pluck('session_type')->map->value->all())->toEqualCanonicalizing(['teori', 'praktik']);
});
