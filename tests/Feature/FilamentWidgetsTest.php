<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Filament\Dosen\Widgets\DosenPendingGradingsWidget;
use App\Filament\Dosen\Widgets\DosenStatsOverviewWidget;
use App\Filament\Dosen\Widgets\DosenUpcomingScheduleWidget;
use App\Filament\Widgets\AdminActiveCohortsWidget;
use App\Filament\Widgets\AdminStatsOverviewWidget;
use App\Filament\Widgets\AdminTodaySchedulesWidget;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\PracticeSubmission;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Superadmin->value);

    $this->dosen = User::factory()->create(['name' => 'Capt. Dosen Pengampu']);
    $this->dosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create([
        'name' => 'Taruna Bahari',
        'identity_number' => 'NIT-9901',
    ]);
    $this->taruna->assignRole(UserRole::Taruna->value);

    $this->program = TrainingProgram::query()->create([
        'code' => 'AFF',
        'name' => 'Advanced Fire Fighting',
        'standard_days' => 5,
        'is_active' => true,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'AFF-WIDGET-01',
        'name' => 'Angkatan AFF Aktif',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-05',
        'status' => CohortStatus::Berjalan,
    ]);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    $this->facility = Facility::query()->create([
        'code' => 'SIM-RADAR',
        'name' => 'Simulator Radar & ARPA',
        'type' => \App\Enums\FacilityType::FullMissionBridgeSimulator,
        'capacity' => 15,
        'is_active' => true,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'AFF-01',
        'title' => 'Fire Prevention and Control',
    ]);
    $this->course->lecturers()->attach($this->dosen->id);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'T1',
        'title' => 'Bab Taktik Pemadaman',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.1',
        'title' => 'Simulasi Pemadaman Kamar Mesin',
        'sort_order' => 1,
        'has_mandatory_practice' => true,
    ]);
});

test('admin widgets render statistics, today schedules, and active cohorts correctly', function (): void {
    $nowWita = CarbonImmutable::now('Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'facility_id' => $this->facility->id,
        'dosen_id' => $this->dosen->id,
        'session_type' => SessionType::Praktik,
        'waktu_mulai' => $nowWita->setTime(9, 0),
        'waktu_selesai' => $nowWita->setTime(11, 0),
        'unlock_at' => $nowWita->setTime(9, 0),
    ]);

    $this->actingAs($this->admin);

    livewire(AdminStatsOverviewWidget::class)
        ->assertSuccessful();

    livewire(AdminTodaySchedulesWidget::class)
        ->assertSuccessful()
        ->call('loadTable')
        ->assertCanSeeTableRecords(TrainingSchedule::query()->whereDate('waktu_mulai', $nowWita->toDateString())->get());

    livewire(AdminActiveCohortsWidget::class)
        ->assertSuccessful()
        ->call('loadTable')
        ->assertCanSeeTableRecords(Cohort::query()->where('status', CohortStatus::Berjalan)->get());
});

test('dosen widgets render teaching stats, upcoming schedules, and pending practice gradings', function (): void {
    $nowWita = CarbonImmutable::now('Asia/Makassar');

    $schedule = TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'facility_id' => $this->facility->id,
        'dosen_id' => $this->dosen->id,
        'session_type' => SessionType::Praktik,
        'waktu_mulai' => $nowWita->addDay()->setTime(8, 0),
        'waktu_selesai' => $nowWita->addDay()->setTime(10, 0),
        'unlock_at' => $nowWita->addDay()->setTime(8, 0),
    ]);

    $submission = PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/radar.pdf',
        'submitted_at' => now(),
        'score' => null,
        'is_passed' => null,
    ]);

    $this->actingAs($this->dosen);

    livewire(DosenStatsOverviewWidget::class)
        ->assertSuccessful();

    livewire(DosenUpcomingScheduleWidget::class)
        ->assertSuccessful()
        ->call('loadTable')
        ->assertCanSeeTableRecords([$schedule]);

    livewire(DosenPendingGradingsWidget::class)
        ->assertSuccessful()
        ->call('loadTable')
        ->assertCanSeeTableRecords([$submission]);
});
