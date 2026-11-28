<?php

declare(strict_types=1);

use App\Enums\CohortStatus;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\RekapNilaiPage;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\TrainingProgram;
use App\Models\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Superadmin->value);
    $this->actingAs($this->admin);
});

it('can render rekap nilai page and filter course grades using filament filter schema', function () {
    $programA = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    $programB = TrainingProgram::query()->create([
        'code' => 'AFF',
        'name' => 'Advanced Fire Fighting',
        'standard_days' => 5,
        'is_active' => true,
    ]);

    $cohortA = Cohort::query()->create([
        'training_program_id' => $programA->id,
        'code' => 'BST-01',
        'name' => 'BST Angkatan I',
        'tanggal_mulai' => '2026-11-01',
        'tanggal_selesai' => '2026-11-09',
        'status' => CohortStatus::Berjalan,
    ]);

    $cohortB = Cohort::query()->create([
        'training_program_id' => $programB->id,
        'code' => 'AFF-01',
        'name' => 'AFF Angkatan I',
        'tanggal_mulai' => '2026-11-10',
        'tanggal_selesai' => '2026-11-15',
        'status' => CohortStatus::Berjalan,
    ]);

    $courseA = Course::query()->create([
        'training_program_id' => $programA->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
    ]);

    $courseB = Course::query()->create([
        'training_program_id' => $programB->id,
        'code' => 'AFF-01',
        'title' => 'Fire Prevention and Fire Fighting',
    ]);

    $taruna1 = User::factory()->create(['identity_number' => '2026.DKP.001']);
    $taruna1->assignRole(UserRole::Taruna->value);

    $taruna2 = User::factory()->create(['identity_number' => '2026.DKP.002']);
    $taruna2->assignRole(UserRole::Taruna->value);

    $gradeA = CourseGrade::query()->create([
        'cohort_id' => $cohortA->id,
        'course_id' => $courseA->id,
        'user_id' => $taruna1->id,
        'teori_kuis_score' => 90,
        'praktik_score' => 85,
        'ujian_akhir_score' => 80,
        'final_score' => 84,
        'is_passed' => true,
        'calculated_at' => now('Asia/Makassar'),
    ]);

    $gradeB = CourseGrade::query()->create([
        'cohort_id' => $cohortB->id,
        'course_id' => $courseB->id,
        'user_id' => $taruna2->id,
        'teori_kuis_score' => 50,
        'praktik_score' => 60,
        'ujian_akhir_score' => 40,
        'final_score' => 50,
        'is_passed' => false,
        'calculated_at' => now('Asia/Makassar'),
    ]);

    livewire(RekapNilaiPage::class)
        ->assertOk()
        ->loadTable()
        ->assertTableFilterExists('akademik')
        ->filterTable('akademik', [
            'cohort_id' => $cohortA->id,
            'course_id' => $courseA->id,
            'is_passed' => '1',
        ])
        ->assertCanSeeTableRecords([$gradeA])
        ->assertCanNotSeeTableRecords([$gradeB])
        ->filterTable('akademik', [
            'cohort_id' => $cohortB->id,
            'course_id' => $courseB->id,
            'is_passed' => '0',
        ])
        ->assertCanSeeTableRecords([$gradeB])
        ->assertCanNotSeeTableRecords([$gradeA]);
});

it('can trigger excel export header action on rekap nilai page', function () {
    $program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    $cohort = Cohort::query()->create([
        'training_program_id' => $program->id,
        'code' => 'BST-01',
        'name' => 'BST Angkatan I',
        'tanggal_mulai' => '2026-11-01',
        'tanggal_selesai' => '2026-11-09',
        'status' => CohortStatus::Berjalan,
    ]);

    $course = Course::query()->create([
        'training_program_id' => $program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
    ]);

    livewire(RekapNilaiPage::class)
        ->filterTable('akademik', [
            'cohort_id' => $cohort->id,
            'course_id' => $course->id,
        ])
        ->callAction('export_excel')
        ->assertNotified('Ekspor Berhasil');
});
