<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CohortStatus;
use App\Enums\GradingStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use App\Services\GradingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class TrainingScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $gradingService = app(GradingService::class);

        $facilities = Facility::query()->get()->keyBy('code');
        $lecturers = User::query()->role(UserRole::Dosen->value)->get()->keyBy('email');
        $tarunas = User::query()->role(UserRole::Taruna->value)->get();

        $dosenPst = $lecturers->get('dosen.pst@lentera.poltekpelbarombong.ac.id');
        $dosenFpff = $lecturers->get('dosen.fpff@lentera.poltekpelbarombong.ac.id');
        $dosenMedis = $lecturers->get('dosen.medis@lentera.poltekpelbarombong.ac.id');
        $dosenNautika = $lecturers->get('dosen.nautika@lentera.poltekpelbarombong.ac.id');
        $dosenTeknika = $lecturers->get('dosen.teknika@lentera.poltekpelbarombong.ac.id');

        $bstProgram = TrainingProgram::query()->where('code', 'BST')->firstOrFail();
        $bstCourse = Course::query()->where('code', 'BST-01')->firstOrFail();
        $bstSubTopics = $bstCourse->getOrderedSubTopics();

        // 1. Cohort BST Angkatan XI (Minggu 48 - 49: 23 Nov - 02 Des 2026) - Sedang Berjalan
        $bstCohort11 = Cohort::query()->updateOrCreate(
            ['code' => 'BST-2026-XI'],
            [
                'training_program_id' => $bstProgram->id,
                'name' => 'BST Angkatan XI Gelombang Berjalan November-Desember 2026',
                'tanggal_mulai' => '2026-11-23',
                'tanggal_selesai' => '2026-12-02',
                'status' => CohortStatus::Berjalan,
                'notes' => 'Angkatan Pilot Project LENTERA Poltekpel Barombong 2026.',
            ]
        );

        // Enroll tarunas to BST Cohort 11
        foreach ($tarunas as $taruna) {
            $bstCohort11->tarunas()->syncWithoutDetaching([
                $taruna->id => ['enrolled_at' => CarbonImmutable::parse('2026-11-20 08:00:00', 'Asia/Makassar'), 'status' => 'aktif'],
            ]);
        }

        // Generate schedule for all 20 Sub Topics in BST Cohort 11 across 9 working days
        // Days: 23 Nov (Sen), 24 Nov (Sel), 25 Nov (Rab), 26 Nov (Kam - Hari Ini!), 27 Nov (Jum), 28 Nov (Sab), 30 Nov (Sen), 01 Des (Sel), 02 Des (Rab)
        $workingDates = [
            '2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26',
            '2026-11-27', '2026-11-28', '2026-11-30', '2026-12-01', '2026-12-02',
        ];

        $timeSlots = [
            ['08:00', '10:00'],
            ['10:15', '12:15'],
            ['13:30', '15:30'],
            ['15:45', '17:30'],
        ];

        foreach ($bstSubTopics as $index => $subTopic) {
            $dayIndex = (int) floor(($index * count($workingDates)) / max(1, count($bstSubTopics)));
            $dayIndex = min($dayIndex, count($workingDates) - 1);
            $slotIndex = $index % count($timeSlots);

            $dateStr = $workingDates[$dayIndex];
            [$startH, $startM] = explode(':', $timeSlots[$slotIndex][0]);
            [$endH, $endM] = explode(':', $timeSlots[$slotIndex][1]);

            $waktuMulai = CarbonImmutable::parse("{$dateStr} {$startH}:{$startM}:00", 'Asia/Makassar');
            $waktuSelesai = CarbonImmutable::parse("{$dateStr} {$endH}:{$endM}:00", 'Asia/Makassar');
            $unlockAt = $waktuMulai;

            // Select lecturer & facility based on Bab
            $topicCode = $subTopic->topic?->code;
            $dosen = match ($topicCode) {
                'BAB-II' => $dosenFpff ?? $dosenPst,
                'BAB-III' => $dosenMedis ?? $dosenPst,
                default => $dosenPst,
            };

            $facility = match ($topicCode) {
                'BAB-I' => ($subTopic->has_mandatory_practice ? $facilities->get('KLM-01') : $facilities->get('RKL-01')),
                'BAB-II' => ($subTopic->has_mandatory_practice ? $facilities->get('FGD-01') : $facilities->get('RKL-02')),
                'BAB-III' => ($subTopic->has_mandatory_practice ? $facilities->get('LAB-P3K') : $facilities->get('RKL-03')),
                default => $facilities->get('RKL-01'),
            };

            TrainingSchedule::query()->updateOrCreate(
                [
                    'cohort_id' => $bstCohort11->id,
                    'sub_topic_id' => $subTopic->id,
                ],
                [
                    'course_id' => $bstCourse->id,
                    'topic_id' => $subTopic->topic_id,
                    'dosen_id' => $dosen?->id,
                    'facility_id' => $facility?->id,
                    'session_type' => $subTopic->has_mandatory_practice ? SessionType::Praktik : SessionType::Teori,
                    'title' => "{$subTopic->code} — {$subTopic->title}",
                    'waktu_mulai' => $waktuMulai,
                    'waktu_selesai' => $waktuSelesai,
                    'unlock_at' => $unlockAt,
                    'is_override_unlocked' => false,
                ]
            );
        }

        // Add Final Exam schedule on the last day (02 Des 2026, 09:00 - 11:30 WITA)
        TrainingSchedule::query()->updateOrCreate(
            [
                'cohort_id' => $bstCohort11->id,
                'course_id' => $bstCourse->id,
                'session_type' => SessionType::UjianAkhir,
            ],
            [
                'topic_id' => null,
                'sub_topic_id' => null,
                'dosen_id' => $dosenPst?->id,
                'facility_id' => $facilities->get('RKL-01')?->id,
                'title' => 'Ujian Akhir Komprehensif BST (Pilihan Ganda, Esai & Praktik Akhir)',
                'waktu_mulai' => CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Makassar'),
                'waktu_selesai' => CarbonImmutable::parse('2026-12-02 11:30:00', 'Asia/Makassar'),
                'unlock_at' => CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Makassar'),
                'is_override_unlocked' => false,
            ]
        );

        // 2. Cohort BST Angkatan XII (Minggu 50 - 51: 07 Des - 16 Des 2026 / 9 hari kerja) - Terjadwal
        Cohort::query()->updateOrCreate(
            ['code' => 'BST-2026-XII'],
            [
                'training_program_id' => $bstProgram->id,
                'name' => 'BST Angkatan XII Desember 2026',
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => '2026-12-16',
                'status' => CohortStatus::Terjadwal,
                'notes' => 'Angkatan reguler Desember 2026.',
            ]
        );

        // 3. Other Non-Revalidation DKP Cohorts for late Nov - Dec 2026 (Minggu 48 s.d. 52)
        $otherCohortsData = [
            [
                'code' => 'AFF',
                'cohort_code' => 'AFF-2026-V',
                'cohort_name' => 'AFF Angkatan V Desember 2026',
                'start' => '2026-12-07',
                'end' => '2026-12-11',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenFpff,
                'facility' => $facilities->get('FGD-01'),
            ],
            [
                'code' => 'SAT',
                'cohort_code' => 'SAT-2026-IX',
                'cohort_name' => 'SAT Angkatan IX Akhir November 2026',
                'start' => '2026-11-30',
                'end' => '2026-11-30',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenPst,
                'facility' => $facilities->get('RKL-02'),
            ],
            [
                'code' => 'SDSD',
                'cohort_code' => 'SDSD-2026-VII',
                'cohort_name' => 'SDSD Angkatan VII Desember 2026',
                'start' => '2026-12-01',
                'end' => '2026-12-02',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenPst,
                'facility' => $facilities->get('RKL-03'),
            ],
            [
                'code' => 'MFA',
                'cohort_code' => 'MFA-2026-IV',
                'cohort_name' => 'MFA Angkatan IV Desember 2026',
                'start' => '2026-12-14',
                'end' => '2026-12-17',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenMedis,
                'facility' => $facilities->get('LAB-P3K'),
            ],
            [
                'code' => 'MC',
                'cohort_code' => 'MC-2026-III',
                'cohort_name' => 'MC Angkatan III Desember 2026',
                'start' => '2026-12-07',
                'end' => '2026-12-12',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenMedis,
                'facility' => $facilities->get('LAB-P3K'),
            ],
            [
                'code' => 'ECDIS',
                'cohort_code' => 'ECDIS-2026-VIII',
                'cohort_name' => 'ECDIS Angkatan VIII Desember 2026',
                'start' => '2026-12-14',
                'end' => '2026-12-18',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenNautika,
                'facility' => $facilities->get('LAB-GMDSS'),
            ],
            [
                'code' => 'BRM',
                'cohort_code' => 'BRM-2026-VI',
                'cohort_name' => 'BRM Angkatan VI Desember 2026',
                'start' => '2026-12-01',
                'end' => '2026-12-04',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenNautika,
                'facility' => $facilities->get('FMBS-01'),
            ],
            [
                'code' => 'ERM',
                'cohort_code' => 'ERM-2026-V',
                'cohort_name' => 'ERM Angkatan V Desember 2026',
                'start' => '2026-12-08',
                'end' => '2026-12-11',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenTeknika,
                'facility' => $facilities->get('ERS-01'),
            ],
            [
                'code' => 'ERS',
                'cohort_code' => 'ERS-2026-IV',
                'cohort_name' => 'ERS Angkatan IV Desember 2026',
                'start' => '2026-12-14',
                'end' => '2026-12-18',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenTeknika,
                'facility' => $facilities->get('ERS-01'),
            ],
            [
                'code' => 'SSO',
                'cohort_code' => 'SSO-2026-V',
                'cohort_name' => 'SSO Angkatan V Desember 2026',
                'start' => '2026-12-02',
                'end' => '2026-12-04',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenPst,
                'facility' => $facilities->get('RKL-02'),
            ],
            [
                'code' => 'PSCRB',
                'cohort_code' => 'PSCRB-2026-VI',
                'cohort_name' => 'PSCRB Angkatan VI Desember 2026',
                'start' => '2026-12-07',
                'end' => '2026-12-11',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenPst,
                'facility' => $facilities->get('KLM-01'),
            ],
            [
                'code' => 'BTOCT',
                'cohort_code' => 'BTOCT-2026-V',
                'cohort_name' => 'BTOCT Angkatan V November-Desember 2026',
                'start' => '2026-11-30',
                'end' => '2026-12-04',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenTeknika,
                'facility' => $facilities->get('RKL-03'),
            ],
            [
                'code' => 'GOC_GMDSS',
                'cohort_code' => 'GMDSS-2026-III',
                'cohort_name' => 'GOC-GMDSS Angkatan III Desember 2026',
                'start' => '2026-12-01',
                'end' => '2026-12-11',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenNautika,
                'facility' => $facilities->get('LAB-GMDSS'),
            ],
            [
                'code' => 'CMT',
                'cohort_code' => 'CMT-2026-IV',
                'cohort_name' => 'CMT Angkatan IV Desember 2026',
                'start' => '2026-12-15',
                'end' => '2026-12-16',
                'status' => CohortStatus::Terjadwal,
                'dosen' => $dosenPst,
                'facility' => $facilities->get('RKL-02'),
            ],
        ];

        foreach ($otherCohortsData as $item) {
            $prog = TrainingProgram::query()->where('code', $item['code'])->first();

            if ($prog === null) {
                continue;
            }

            $c = Cohort::query()->updateOrCreate(
                ['code' => $item['cohort_code']],
                [
                    'training_program_id' => $prog->id,
                    'name' => $item['cohort_name'],
                    'tanggal_mulai' => $item['start'],
                    'tanggal_selesai' => $item['end'],
                    'status' => $item['status'],
                    'notes' => 'Jadwal Kalender Diklat DKP Poltekpel Barombong Q4 2026.',
                ]
            );

            // Also create Course for this program if not present
            $courseForProg = Course::query()->firstOrCreate(
                ['training_program_id' => $prog->id],
                [
                    'code' => $prog->code.'-01',
                    'title' => $prog->name,
                    'stcw_competence_code' => $prog->stcw_reference,
                    'imo_model_course_ref' => $prog->imo_model_course,
                    'jp' => (int) ($prog->standard_days * 8),
                    'passing_grade' => 70.00,
                    'bobot_teori_kuis' => 30,
                    'bobot_praktik' => 30,
                    'bobot_ujian_akhir' => 40,
                    'description' => $prog->description,
                ]
            );

            // Create initial training schedule for overview
            TrainingSchedule::query()->updateOrCreate(
                [
                    'cohort_id' => $c->id,
                    'course_id' => $courseForProg->id,
                ],
                [
                    'topic_id' => null,
                    'sub_topic_id' => null,
                    'dosen_id' => $item['dosen']?->id,
                    'facility_id' => $item['facility']?->id,
                    'session_type' => SessionType::Teori,
                    'title' => "Sesi Pembuka {$c->name}",
                    'waktu_mulai' => CarbonImmutable::parse("{$item['start']} 08:00:00", 'Asia/Makassar'),
                    'waktu_selesai' => CarbonImmutable::parse("{$item['start']} 12:00:00", 'Asia/Makassar'),
                    'unlock_at' => CarbonImmutable::parse("{$item['start']} 08:00:00", 'Asia/Makassar'),
                    'is_override_unlocked' => false,
                ]
            );
        }

        // 4. Sample Progress & Submissions for Taruna (Ahmad Fauzan Al-Bahri) to demonstrate dual unlock:
        $mainTaruna = $tarunas->first();

        if ($mainTaruna !== null) {
            $sub11 = $bstSubTopics->firstWhere('code', '1.1');
            $sub12 = $bstSubTopics->firstWhere('code', '1.2');

            if ($sub11 !== null) {
                // Mark 1.1 as opened and completed
                SubTopicProgress::query()->updateOrCreate(
                    [
                        'cohort_id' => $bstCohort11->id,
                        'sub_topic_id' => $sub11->id,
                        'user_id' => $mainTaruna->id,
                    ],
                    [
                        'opened_at' => CarbonImmutable::parse('2026-11-23 08:15:00', 'Asia/Makassar'),
                        'completed_at' => CarbonImmutable::parse('2026-11-23 09:45:00', 'Asia/Makassar'),
                    ]
                );

                $quiz11 = Quiz::query()->where('sub_topic_id', $sub11->id)->first();

                if ($quiz11 !== null) {
                    $attempt11 = QuizAttempt::query()->updateOrCreate(
                        [
                            'quiz_id' => $quiz11->id,
                            'cohort_id' => $bstCohort11->id,
                            'user_id' => $mainTaruna->id,
                            'attempt_number' => 1,
                        ],
                        [
                            'started_at' => CarbonImmutable::parse('2026-11-23 09:15:00', 'Asia/Makassar'),
                            'submitted_at' => CarbonImmutable::parse('2026-11-23 09:35:00', 'Asia/Makassar'),
                            'auto_score' => 100.00,
                            'essay_score' => 85.00,
                            'total_score' => 92.50,
                            'is_passed' => true,
                            'grading_status' => GradingStatus::Graded,
                            'graded_by' => $dosenPst?->id,
                            'graded_at' => CarbonImmutable::parse('2026-11-23 11:00:00', 'Asia/Makassar'),
                        ]
                    );

                    // Seed answer records
                    foreach ($quiz11->questions as $q) {
                        $attempt11->answers()->updateOrCreate(
                            ['quiz_question_id' => $q->id],
                            [
                                'selected_option' => $q->correct_option,
                                'essay_answer' => 'Saya wajib segera mengenakan lifejacket, membawa selimut hangat, dan melapor ke muster station sesuai sijil darurat kapal.',
                                'is_correct' => true,
                                'score' => (float) $q->max_score,
                                'feedback' => 'Sangat baik dan tepat sesuai SOP SOLAS.',
                            ]
                        );
                    }
                }
            }

            if ($sub12 !== null) {
                // SubTopic 1.2 is opened, and Taruna uploaded practice submission
                SubTopicProgress::query()->updateOrCreate(
                    [
                        'cohort_id' => $bstCohort11->id,
                        'sub_topic_id' => $sub12->id,
                        'user_id' => $mainTaruna->id,
                    ],
                    [
                        'opened_at' => CarbonImmutable::parse('2026-11-23 10:30:00', 'Asia/Makassar'),
                        'completed_at' => null,
                    ]
                );

                $sched12 = TrainingSchedule::query()
                    ->where('cohort_id', $bstCohort11->id)
                    ->where('sub_topic_id', $sub12->id)
                    ->first();

                PracticeSubmission::query()->updateOrCreate(
                    [
                        'cohort_id' => $bstCohort11->id,
                        'sub_topic_id' => $sub12->id,
                        'user_id' => $mainTaruna->id,
                    ],
                    [
                        'training_schedule_id' => $sched12?->id,
                        'file_path' => 'practice/laporan_praktik_1_2_ahmad_fauzan.pdf',
                        'original_filename' => 'Laporan_Praktik_Lifejacket_Immersion_Suit_Ahmad_Fauzan.pdf',
                        'notes' => 'Telah melaksanakan lompatan 3 meter dan formasi HELP di Kolam Survival Poltekpel Barombong.',
                        'score' => 88.00,
                        'evaluation_notes' => 'Demonstrasi posisi melompat dan penutupan hidung/mulut sempurna. Tahan posisi HELP 10 menit.',
                        'is_passed' => true,
                        'graded_by' => $dosenPst?->id,
                        'graded_at' => CarbonImmutable::parse('2026-11-24 14:00:00', 'Asia/Makassar'),
                        'submitted_at' => CarbonImmutable::parse('2026-11-23 16:30:00', 'Asia/Makassar'),
                    ]
                );
            }

            // Recalculate course grade for main taruna
            $gradingService->recalculateCourseGrade($bstCohort11, $bstCourse, $mainTaruna);
        }
    }
}
