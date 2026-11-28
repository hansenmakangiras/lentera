<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CohortStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\CalendarImportBatch;
use App\Models\CalendarImportRow;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\Holiday;
use App\Models\SubTopic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateInterval;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

final readonly class CalendarImportService
{
    public function __construct(
        private ScheduleConflictService $conflictService,
    ) {}

    public function generateTemplateFile(): string
    {
        $tempPath = storage_path('app/private/template_kalender_diklat_lentera.xlsx');
        $dir = dirname($tempPath);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $writer = new Writer;
        $writer->openToFile($tempPath);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Kalender Diklat DKP');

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
            'Angkatan BST Gelombang XII Desember 2026',
            '2026-12-07',
            '2026-12-16',
            'dosen.pst@lentera.poltekpelbarombong.ac.id',
            'RKL-01',
        ]));

        $writer->addRow(Row::fromValues([
            'AFF',
            'Angkatan AFF Gelombang V Desember 2026',
            '2026-12-14',
            '2026-12-18',
            'dosen.fpff@lentera.poltekpelbarombong.ac.id',
            'FGD-01',
        ]));

        $guideSheet = $writer->addNewSheetAndMakeItCurrent();
        $guideSheet->setName('Petunjuk Pengisian');
        $writer->addRow(Row::fromValues(['Kolom', 'Keterangan']));
        $writer->addRow(Row::fromValues(['kode_diklat', 'Kode DKP Non-Revalidasi resmi (contoh: BST, AFF, SAT, MFA, ECDIS). Baris REVALIDASI/UPDATING/RENEWAL otomatis diabaikan.']));
        $writer->addRow(Row::fromValues(['nama_angkatan', 'Nama angkatan / gelombang pelatihan.']));
        $writer->addRow(Row::fromValues(['tanggal_mulai', 'Format YYYY-MM-DD (zona waktu WITA / Asia/Makassar).']));
        $writer->addRow(Row::fromValues(['tanggal_selesai', 'Format YYYY-MM-DD (harus >= tanggal_mulai).']));
        $writer->addRow(Row::fromValues(['email_dosen', 'Email akun Dosen pengampu yang terdaftar di LENTERA.']));
        $writer->addRow(Row::fromValues(['kode_fasilitas', 'Kode fasilitas/simulator/lab (contoh: RKL-01, KLM-01, FGD-01, FMBS-01).']));

        $writer->close();

        return $tempPath;
    }

    public function stageFromXlsx(string $filePath, string $originalFilename, User $uploader): CalendarImportBatch
    {
        $reader = new Reader;
        $reader->open($filePath);

        $holidays = Holiday::query()
            ->pluck('date')
            ->map(fn ($d): string => CarbonImmutable::parse($d, 'Asia/Makassar')->toDateString())
            ->all();

        $programsByCode = TrainingProgram::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (TrainingProgram $p): string => mb_strtoupper(mb_trim($p->code)));

        $facilitiesByCode = Facility::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (Facility $f): string => mb_strtoupper(mb_trim($f->code)));

        $lecturersByEmail = User::query()
            ->role(UserRole::Dosen->value)
            ->get()
            ->keyBy(fn (User $u): string => mb_strtolower(mb_trim($u->email)));

        $batch = CalendarImportBatch::query()->create([
            'uploaded_by' => $uploader->id,
            'original_filename' => $originalFilename,
            'status' => 'staging',
        ]);

        $inMemoryCandidates = [];
        $totalRows = 0;
        $validRows = 0;
        $filteredRows = 0;
        $conflictRows = 0;
        $errorRows = 0;

        foreach ($reader->getSheetIterator() as $sheetIndex => $sheet) {
            if ($sheetIndex > 1) {
                break;
            }

            $headerMap = null;

            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                $values = $row->toArray();

                if ($rowIndex === 1) {
                    $headerMap = array_map(
                        fn (bool|DateInterval|DateTimeInterface|float|int|string|null $v): string => mb_strtolower(mb_trim((string) $v)),
                        $values
                    );

                    continue;
                }

                $joined = mb_trim(implode('', array_map(fn (bool|DateInterval|DateTimeInterface|float|int|string|null $v): string => (string) $v, $values)));

                if ($joined === '') {
                    continue;
                }

                $totalRows++;
                $assoc = $this->mapRowValues($headerMap ?? [], $values);

                $kodeDiklat = mb_trim($assoc['kode_diklat']);
                $namaAngkatan = mb_trim($assoc['nama_angkatan']);
                $rawMulai = $assoc['tanggal_mulai'];
                $rawSelesai = $assoc['tanggal_selesai'];
                $emailDosen = mb_trim($assoc['email_dosen']);
                $kodeFasilitas = mb_trim($assoc['kode_fasilitas']);

                if ($this->containsExcludedKeyword($kodeDiklat.' '.$namaAngkatan)) {
                    $filteredRows++;
                    CalendarImportRow::query()->create([
                        'batch_id' => $batch->id,
                        'row_number' => $rowIndex,
                        'kode_diklat' => $kodeDiklat,
                        'nama_angkatan' => $namaAngkatan,
                        'tanggal_mulai' => $rawMulai,
                        'tanggal_selesai' => $rawSelesai,
                        'email_dosen' => $emailDosen,
                        'kode_fasilitas' => $kodeFasilitas,
                        'status' => 'filtered_revalidasi',
                        'status_message' => 'Diabaikan otomatis: mengandung kata REVALIDASI / UPDATING / RENEWAL (fokus pilot project hanya DKP non-revalidasi).',
                    ]);

                    continue;
                }

                $errors = [];
                /** @var ?TrainingProgram $program */
                $program = $programsByCode->get(mb_strtoupper($kodeDiklat));

                if ($program === null) {
                    $errors[] = "Kode diklat '{$kodeDiklat}' tidak ditemukan pada master DKP non-revalidasi.";
                }

                /** @var ?User $dosen */
                $dosen = $lecturersByEmail->get(mb_strtolower($emailDosen));

                if ($dosen === null) {
                    $errors[] = "Email dosen '{$emailDosen}' tidak terdaftar sebagai Dosen.";
                }

                /** @var ?Facility $facility */
                $facility = $facilitiesByCode->get(mb_strtoupper($kodeFasilitas));

                if ($facility === null) {
                    $errors[] = "Kode fasilitas '{$kodeFasilitas}' tidak ditemukan.";
                }

                $startDate = $this->parseDate($rawMulai);
                $endDate = $this->parseDate($rawSelesai);

                if (! $startDate instanceof CarbonImmutable || ! $endDate instanceof CarbonImmutable) {
                    $errors[] = 'Format tanggal_mulai / tanggal_selesai tidak valid (gunakan YYYY-MM-DD).';
                } elseif ($endDate->lt($startDate)) {
                    $errors[] = 'tanggal_selesai harus lebih besar atau sama dengan tanggal_mulai.';
                }

                if ($namaAngkatan === '') {
                    $errors[] = 'nama_angkatan wajib diisi.';
                }

                if ($errors !== []) {
                    $errorRows++;
                    CalendarImportRow::query()->create([
                        'batch_id' => $batch->id,
                        'row_number' => $rowIndex,
                        'kode_diklat' => $kodeDiklat,
                        'nama_angkatan' => $namaAngkatan,
                        'tanggal_mulai' => $startDate?->toDateString() ?? $rawMulai,
                        'tanggal_selesai' => $endDate?->toDateString() ?? $rawSelesai,
                        'email_dosen' => $emailDosen,
                        'kode_fasilitas' => $kodeFasilitas,
                        'training_program_id' => $program?->id,
                        'dosen_id' => $dosen?->id,
                        'facility_id' => $facility?->id,
                        'status' => 'error',
                        'status_message' => implode(' ', $errors),
                    ]);

                    continue;
                }

                $workingDays = $this->getWorkingDays($startDate, $endDate, $holidays);

                if ($workingDays === []) {
                    $errorRows++;
                    CalendarImportRow::query()->create([
                        'batch_id' => $batch->id,
                        'row_number' => $rowIndex,
                        'kode_diklat' => $kodeDiklat,
                        'nama_angkatan' => $namaAngkatan,
                        'tanggal_mulai' => $startDate->toDateString(),
                        'tanggal_selesai' => $endDate->toDateString(),
                        'email_dosen' => $emailDosen,
                        'kode_fasilitas' => $kodeFasilitas,
                        'training_program_id' => $program->id,
                        'dosen_id' => $dosen->id,
                        'facility_id' => $facility->id,
                        'status' => 'error',
                        'status_message' => 'Tidak ada hari efektif (seluruh tanggal jatuh pada hari Minggu atau hari libur kalender).',
                    ]);

                    continue;
                }

                $generated = $this->buildDistributedSchedules(
                    $program,
                    $workingDays,
                    $dosen,
                    $facility,
                    $namaAngkatan,
                    $inMemoryCandidates,
                );

                foreach ($generated['candidates'] as $cand) {
                    $inMemoryCandidates[] = $cand;
                }

                $hasConflicts = $generated['conflicts'] !== [];

                if ($hasConflicts) {
                    $conflictRows++;
                } else {
                    $validRows++;
                }

                CalendarImportRow::query()->create([
                    'batch_id' => $batch->id,
                    'row_number' => $rowIndex,
                    'kode_diklat' => $program->code,
                    'nama_angkatan' => $namaAngkatan,
                    'tanggal_mulai' => $startDate->toDateString(),
                    'tanggal_selesai' => $endDate->toDateString(),
                    'email_dosen' => $dosen->email,
                    'kode_fasilitas' => $facility->code,
                    'training_program_id' => $program->id,
                    'dosen_id' => $dosen->id,
                    'facility_id' => $facility->id,
                    'status' => $hasConflicts ? 'conflict' : 'valid',
                    'status_message' => $hasConflicts
                        ? implode(' | ', $generated['conflicts'])
                        : 'Siap disimpan ('.count($generated['schedules']).' sesi terdistribusi pada '.count($workingDays).' hari efektif WITA).',
                    'generated_schedules' => $generated['schedules'],
                ]);
            }
        }

        $reader->close();

        $batch->forceFill([
            'total_rows' => $totalRows,
            'valid_rows' => $validRows,
            'filtered_revalidasi_rows' => $filteredRows,
            'conflict_rows' => $conflictRows,
            'error_rows' => $errorRows,
        ])->save();

        return $batch->fresh(['rows.trainingProgram', 'rows.dosen', 'rows.facility']);
    }

    public function confirmBatch(CalendarImportBatch $batch, User $actor, bool $skipConflicts = true): int
    {
        $createdSchedulesCount = 0;

        DB::transaction(function () use ($batch, $actor, $skipConflicts, &$createdSchedulesCount): void {
            /** @var CalendarImportBatch $lockedBatch */
            $lockedBatch = CalendarImportBatch::query()
                ->with('rows')
                ->lockForUpdate()
                ->findOrFail($batch->id);

            if ($lockedBatch->status !== 'staging') {
                throw new RuntimeException('Batch staging ini sudah pernah dikonfirmasi atau tidak lagi berstatus staging.');
            }

            $allowedStatuses = $skipConflicts ? ['valid'] : ['valid', 'conflict'];
            $confirmableRows = $lockedBatch->rows->filter(
                fn (CalendarImportRow $r): bool => in_array($r->status, $allowedStatuses, true)
                    && $r->training_program_id !== null
                    && $r->generated_schedules !== null
            );

            if ($confirmableRows->isEmpty()) {
                throw new RuntimeException('Tidak ada baris valid yang dapat dikonfirmasi untuk disimpan ke kalender.');
            }

            foreach ($confirmableRows as $row) {
                $cohortCode = mb_strtoupper(Str::slug($row->kode_diklat.'-'.$row->nama_angkatan.'-'.mb_substr(md5($row->nama_angkatan.$row->tanggal_mulai), 0, 4)));

                $cohort = Cohort::query()->firstOrCreate(
                    ['name' => $row->nama_angkatan, 'training_program_id' => $row->training_program_id],
                    [
                        'code' => mb_substr($cohortCode, 0, 58),
                        'tanggal_mulai' => $row->tanggal_mulai,
                        'tanggal_selesai' => $row->tanggal_selesai,
                        'status' => CohortStatus::Terjadwal,
                        'notes' => 'Dibuat melalui Import Kalender Diklat (.xlsx)',
                    ]
                );

                foreach ($row->generated_schedules as $item) {
                    $sessionType = SessionType::from($item['session_type']);
                    $matchAttributes = $item['sub_topic_id'] !== null
                        ? [
                            'cohort_id' => $cohort->id,
                            'sub_topic_id' => $item['sub_topic_id'],
                            'session_type' => $sessionType,
                        ]
                        : ($sessionType === SessionType::UjianAkhir
                            ? [
                                'cohort_id' => $cohort->id,
                                'course_id' => $item['course_id'],
                                'session_type' => SessionType::UjianAkhir,
                            ]
                            : [
                                'cohort_id' => $cohort->id,
                                'course_id' => $item['course_id'],
                                'session_type' => $sessionType,
                                'waktu_mulai' => $item['waktu_mulai'],
                            ]);

                    $existing = TrainingSchedule::query()->where($matchAttributes)->first();

                    if ($skipConflicts) {
                        $start = CarbonImmutable::parse($item['waktu_mulai'], 'Asia/Makassar');
                        $end = CarbonImmutable::parse($item['waktu_selesai'], 'Asia/Makassar');

                        $conflict = $this->conflictService->checkConflict(
                            $start,
                            $end,
                            $row->facility_id,
                            $row->dosen_id,
                            $existing?->id,
                            $cohort->id
                        );

                        if ($conflict['has_conflict']) {
                            throw new RuntimeException(
                                "Konflik jadwal terdeteksi saat konfirmasi ({$row->nama_angkatan} — {$item['title']}): "
                                .implode(' ', $conflict['messages'])
                            );
                        }
                    }

                    TrainingSchedule::query()->updateOrCreate(
                        $matchAttributes,
                        [
                            'course_id' => $item['course_id'],
                            'topic_id' => $item['topic_id'],
                            'sub_topic_id' => $item['sub_topic_id'],
                            'dosen_id' => $row->dosen_id,
                            'facility_id' => $row->facility_id,
                            'session_type' => $sessionType,
                            'title' => $item['title'],
                            'waktu_mulai' => $item['waktu_mulai'],
                            'waktu_selesai' => $item['waktu_selesai'],
                            'unlock_at' => $item['unlock_at'],
                        ]
                    );

                    $createdSchedulesCount++;
                }
            }

            $lockedBatch->forceFill([
                'status' => 'confirmed',
                'confirmed_at' => CarbonImmutable::now('Asia/Makassar'),
            ])->save();

            activity('kalender_diklat')
                ->causedBy($actor)
                ->performedOn($lockedBatch)
                ->withProperties([
                    'filename' => $lockedBatch->original_filename,
                    'created_schedules' => $createdSchedulesCount,
                    'filtered_revalidasi' => $lockedBatch->filtered_revalidasi_rows,
                ])
                ->log("Konfirmasi Import Kalender Diklat ({$lockedBatch->original_filename}): {$createdSchedulesCount} jadwal disimpan.");
        });

        return $createdSchedulesCount;
    }

    /**
     * @param  list<CarbonImmutable>  $workingDays
     * @param  list<array{waktu_mulai: string, waktu_selesai: string, facility_id: ?int, dosen_id: ?int, cohort_label: string}>  $inMemoryCandidates
     * @return array{schedules: list<array<string, mixed>>, candidates: list<array<string, mixed>>, conflicts: list<string>}
     */
    private function buildDistributedSchedules(
        TrainingProgram $program,
        array $workingDays,
        User $dosen,
        Facility $facility,
        string $cohortLabel,
        array $inMemoryCandidates,
    ): array {
        $courses = Course::query()
            ->where('training_program_id', $program->id)
            ->orderBy('id')
            ->get();

        $subTopics = collect();

        foreach ($courses as $course) {
            $subTopics = $subTopics->concat($course->getOrderedSubTopics()->map(fn (SubTopic $st): array => [
                'course_id' => $course->id,
                'course_title' => $course->title,
                'topic_id' => $st->topic_id,
                'sub_topic' => $st,
            ]));
        }

        $schedules = [];
        $candidates = [];
        $conflicts = [];
        $allCandidates = $inMemoryCandidates;

        if ($subTopics->isEmpty()) {
            $course = $courses->first();

            if ($course !== null) {
                $day = $workingDays[0];
                $start = $day->setTime(8, 0);
                $end = $day->setTime(12, 0);

                $dbConflict = $this->conflictService->checkConflict($start, $end, $facility->id, $dosen->id);
                $memConflict = $this->conflictService->checkInMemoryConflict($start, $end, $facility->id, $dosen->id, $allCandidates, $cohortLabel);
                $conflicts = array_merge($dbConflict['messages'], $memConflict);

                $schedules[] = [
                    'course_id' => $course->id,
                    'topic_id' => null,
                    'sub_topic_id' => null,
                    'sub_topic_code' => '-',
                    'sub_topic_title' => $course->title,
                    'session_type' => SessionType::Teori->value,
                    'title' => $course->title,
                    'waktu_mulai' => $start->toDateTimeString(),
                    'waktu_selesai' => $end->toDateTimeString(),
                    'unlock_at' => $start->toDateTimeString(),
                ];

                $candidates[] = [
                    'waktu_mulai' => $start->toDateTimeString(),
                    'waktu_selesai' => $end->toDateTimeString(),
                    'facility_id' => $facility->id,
                    'dosen_id' => $dosen->id,
                    'cohort_label' => $cohortLabel,
                ];
            }

            return [
                'schedules' => $schedules,
                'candidates' => $candidates,
                'conflicts' => array_values(array_unique($conflicts)),
            ];
        }

        $totalSubTopics = $subTopics->count();
        $totalDays = count($workingDays);
        $slotsPerDay = [
            ['08:00', '10:00'],
            ['10:15', '12:15'],
            ['13:30', '15:30'],
            ['15:45', '17:30'],
        ];
        $daySlotCounts = array_fill(0, $totalDays, 0);

        foreach ($subTopics->values() as $index => $entry) {
            /** @var SubTopic $subTopic */
            $subTopic = $entry['sub_topic'];

            $dayIdx = $totalDays === 1
                ? 0
                : (int) floor(($index * $totalDays) / $totalSubTopics);
            $dayIdx = min($dayIdx, $totalDays - 1);

            $currentCountOnDay = $daySlotCounts[$dayIdx];

            if ($currentCountOnDay >= count($slotsPerDay)) {
                $conflicts[] = "Kapasitas slot harian (maksimal 4 sesi/hari) terlampaui untuk {$cohortLabel} pada {$workingDays[$dayIdx]->toDateString()}. Perpanjang rentang tanggal selesai.";
            }

            $slotIdx = $currentCountOnDay % count($slotsPerDay);
            $daySlotCounts[$dayIdx]++;

            [$startHm, $endHm] = $slotsPerDay[$slotIdx];
            [$startH, $startM] = array_map(intval(...), explode(':', $startHm));
            [$endH, $endM] = array_map(intval(...), explode(':', $endHm));

            $day = $workingDays[$dayIdx];
            $start = $day->setTime($startH, $startM);
            $end = $day->setTime($endH, $endM);

            $dbConflict = $this->conflictService->checkConflict($start, $end, $facility->id, $dosen->id);
            $memConflict = $this->conflictService->checkInMemoryConflict($start, $end, $facility->id, $dosen->id, $allCandidates, $cohortLabel);

            foreach (array_merge($dbConflict['messages'], $memConflict) as $msg) {
                $conflicts[] = $msg;
            }

            $sessionType = $subTopic->has_mandatory_practice ? SessionType::Praktik : SessionType::Teori;

            $schedules[] = [
                'course_id' => $entry['course_id'],
                'topic_id' => $entry['topic_id'],
                'sub_topic_id' => $subTopic->id,
                'sub_topic_code' => $subTopic->code,
                'sub_topic_title' => $subTopic->title,
                'session_type' => $sessionType->value,
                'title' => "{$subTopic->code} — {$subTopic->title}",
                'waktu_mulai' => $start->toDateTimeString(),
                'waktu_selesai' => $end->toDateTimeString(),
                'unlock_at' => $start->toDateTimeString(),
            ];

            $candidate = [
                'waktu_mulai' => $start->toDateTimeString(),
                'waktu_selesai' => $end->toDateTimeString(),
                'facility_id' => $facility->id,
                'dosen_id' => $dosen->id,
                'cohort_label' => $cohortLabel,
            ];

            $candidates[] = $candidate;
            $allCandidates[] = $candidate;
        }

        foreach ($courses as $course) {
            if (! $course->finalExam()->where('is_published', true)->exists()) {
                continue;
            }

            $lastDayIdx = $totalDays - 1;
            $lastDay = $workingDays[$lastDayIdx];
            $examSlotIdx = $daySlotCounts[$lastDayIdx];

            if ($examSlotIdx >= count($slotsPerDay)) {
                $conflicts[] = "Slot Ujian Akhir untuk {$course->code} ({$cohortLabel}) pada {$lastDay->toDateString()} melebihi kapasitas 4 sesi/hari.";
                $examSlotIdx %= count($slotsPerDay);
            }

            $daySlotCounts[$lastDayIdx]++;
            [$startHm, $endHm] = $slotsPerDay[$examSlotIdx];
            [$startH, $startM] = array_map(intval(...), explode(':', $startHm));
            [$endH, $endM] = array_map(intval(...), explode(':', $endHm));

            $examStart = $lastDay->setTime($startH, $startM);
            $examEnd = $lastDay->setTime($endH, $endM);

            $dbConflict = $this->conflictService->checkConflict($examStart, $examEnd, $facility->id, $dosen->id);
            $memConflict = $this->conflictService->checkInMemoryConflict($examStart, $examEnd, $facility->id, $dosen->id, $allCandidates, $cohortLabel);

            foreach (array_merge($dbConflict['messages'], $memConflict) as $msg) {
                $conflicts[] = $msg;
            }

            $schedules[] = [
                'course_id' => $course->id,
                'topic_id' => null,
                'sub_topic_id' => null,
                'sub_topic_code' => 'UAS',
                'sub_topic_title' => "Ujian Akhir {$course->title}",
                'session_type' => SessionType::UjianAkhir->value,
                'title' => "Ujian Akhir Komprehensif {$course->code}",
                'waktu_mulai' => $examStart->toDateTimeString(),
                'waktu_selesai' => $examEnd->toDateTimeString(),
                'unlock_at' => $examStart->toDateTimeString(),
            ];

            $examCandidate = [
                'waktu_mulai' => $examStart->toDateTimeString(),
                'waktu_selesai' => $examEnd->toDateTimeString(),
                'facility_id' => $facility->id,
                'dosen_id' => $dosen->id,
                'cohort_label' => $cohortLabel,
            ];

            $candidates[] = $examCandidate;
            $allCandidates[] = $examCandidate;
        }

        return [
            'schedules' => $schedules,
            'candidates' => $candidates,
            'conflicts' => array_values(array_unique($conflicts)),
        ];
    }

    /**
     * @param  list<string>  $holidays
     * @return list<CarbonImmutable>
     */
    private function getWorkingDays(CarbonImmutable $start, CarbonImmutable $end, array $holidays): array
    {
        $days = [];
        $cursor = $start->startOfDay();

        while ($cursor->lte($end->startOfDay())) {
            $isSunday = $cursor->dayOfWeekIso === 7;
            $isHoliday = in_array($cursor->toDateString(), $holidays, true);

            if (! $isSunday && ! $isHoliday) {
                $days[] = $cursor;
            }

            $cursor = $cursor->addDay();
        }

        return $days;
    }

    private function containsExcludedKeyword(string $text): bool
    {
        $upper = mb_strtoupper($text);

        return str_contains($upper, 'REVALIDASI')
            || str_contains($upper, 'UPDATING')
            || str_contains($upper, 'RENEWAL');
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, mixed>  $values
     * @return array{kode_diklat: string, nama_angkatan: string, tanggal_mulai: string, tanggal_selesai: string, email_dosen: string, kode_fasilitas: string}
     */
    private function mapRowValues(array $headers, array $values): array
    {
        $defaults = [
            'kode_diklat' => $this->stringifyCell($values[0] ?? ''),
            'nama_angkatan' => $this->stringifyCell($values[1] ?? ''),
            'tanggal_mulai' => $this->stringifyCell($values[2] ?? ''),
            'tanggal_selesai' => $this->stringifyCell($values[3] ?? ''),
            'email_dosen' => $this->stringifyCell($values[4] ?? ''),
            'kode_fasilitas' => $this->stringifyCell($values[5] ?? ''),
        ];

        if ($headers === []) {
            return $defaults;
        }

        $mapped = $defaults;

        foreach ($headers as $idx => $header) {
            if (array_key_exists($header, $mapped)) {
                $mapped[$header] = $this->stringifyCell($values[$idx] ?? '');
            }
        }

        return $mapped;
    }

    private function stringifyCell(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->timezone('Asia/Makassar')->toDateString();
        }

        return mb_trim((string) $value);
    }

    private function parseDate(string $raw): ?CarbonImmutable
    {
        $raw = mb_trim($raw);

        if ($raw === '') {
            return null;
        }

        try {
            if (is_numeric($raw)) {
                $base = CarbonImmutable::create(1899, 12, 30, 0, 0, 0, 'Asia/Makassar');

                return $base->addDays((int) $raw);
            }

            return CarbonImmutable::parse($raw, 'Asia/Makassar')->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
