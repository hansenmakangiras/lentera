<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CohortStatus;
use App\Models\Facility;
use App\Models\Holiday;
use App\Models\TrainingSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ScheduleConflictService
{
    /**
     * Memeriksa bentrok jadwal fasilitas, dosen, angkatan, serta validasi hari libur / keaktifan fasilitas.
     *
     * @return array{has_conflict: bool, facility_conflict: ?TrainingSchedule, dosen_conflict: ?TrainingSchedule, cohort_conflict: ?TrainingSchedule, messages: list<string>}
     */
    public function checkConflict(
        CarbonInterface $waktuMulai,
        CarbonInterface $waktuSelesai,
        ?int $facilityId,
        ?int $dosenId,
        ?int $excludeScheduleId = null,
        ?int $cohortId = null,
        bool $checkWorkingDayAndFacility = false,
    ): array {
        $messages = [];
        $facilityConflict = null;
        $dosenConflict = null;
        $cohortConflict = null;

        if ($waktuSelesai->lessThanOrEqualTo($waktuMulai)) {
            return [
                'has_conflict' => true,
                'facility_conflict' => null,
                'dosen_conflict' => null,
                'cohort_conflict' => null,
                'messages' => ['Waktu selesai harus lebih besar dari waktu mulai jadwal.'],
            ];
        }

        if ($checkWorkingDayAndFacility) {
            $startWita = CarbonImmutable::instance($waktuMulai)->timezone('Asia/Makassar');

            if ($startWita->dayOfWeekIso === 7) {
                $messages[] = 'Jadwal tidak dapat ditempatkan pada hari Minggu (WITA).';
            }

            $holiday = Holiday::query()
                ->whereDate('date', $startWita->toDateString())
                ->first();

            if ($holiday !== null) {
                $messages[] = "Tanggal jadwal bertepatan dengan hari libur kalender: {$holiday->name}.";
            }

            if ($facilityId !== null) {
                $facility = Facility::query()->find($facilityId);
                if ($facility !== null && ! $facility->is_active) {
                    $messages[] = "Fasilitas ({$facility->name}) sedang berstatus nonaktif.";
                }
            }
        }

        if ($facilityId !== null) {
            $facilityConflict = TrainingSchedule::query()
                ->with(['cohort', 'course', 'facility'])
                ->when($excludeScheduleId !== null, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
                ->where('facility_id', $facilityId)
                ->where('waktu_mulai', '<', $waktuSelesai)
                ->where('waktu_selesai', '>', $waktuMulai)
                ->whereHas('cohort', fn ($q) => $q->where('status', '!=', CohortStatus::Dibatalkan->value))
                ->first();

            if ($facilityConflict !== null) {
                $facilityName = $facilityConflict->facility->name ?? 'Fasilitas';
                $cohortName = $facilityConflict->cohort->name ?? 'Angkatan lain';
                $jam = $facilityConflict->waktu_mulai->timezone('Asia/Makassar')->format('d/m/Y H:i')
                    .' - '.$facilityConflict->waktu_selesai->timezone('Asia/Makassar')->format('H:i').' WITA';
                $messages[] = "Bentrok fasilitas ({$facilityName}) dengan {$cohortName} pada {$jam}.";
            }
        }

        if ($dosenId !== null) {
            $dosenConflict = TrainingSchedule::query()
                ->with(['cohort', 'course', 'dosen'])
                ->when($excludeScheduleId !== null, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
                ->where('dosen_id', $dosenId)
                ->where('waktu_mulai', '<', $waktuSelesai)
                ->where('waktu_selesai', '>', $waktuMulai)
                ->whereHas('cohort', fn ($q) => $q->where('status', '!=', CohortStatus::Dibatalkan->value))
                ->first();

            if ($dosenConflict !== null) {
                $dosenName = $dosenConflict->dosen->name ?? 'Dosen';
                $cohortName = $dosenConflict->cohort->name ?? 'Angkatan lain';
                $jam = $dosenConflict->waktu_mulai->timezone('Asia/Makassar')->format('d/m/Y H:i')
                    .' - '.$dosenConflict->waktu_selesai->timezone('Asia/Makassar')->format('H:i').' WITA';
                $messages[] = "Bentrok jadwal dosen ({$dosenName}) dengan {$cohortName} pada {$jam}.";
            }
        }

        if ($cohortId !== null) {
            $cohortConflict = TrainingSchedule::query()
                ->with(['cohort', 'course'])
                ->when($excludeScheduleId !== null, fn ($q) => $q->where('id', '!=', $excludeScheduleId))
                ->where('cohort_id', $cohortId)
                ->where('waktu_mulai', '<', $waktuSelesai)
                ->where('waktu_selesai', '>', $waktuMulai)
                ->whereHas('cohort', fn ($q) => $q->where('status', '!=', CohortStatus::Dibatalkan->value))
                ->first();

            if ($cohortConflict !== null) {
                $cohortName = $cohortConflict->cohort->name ?? 'Angkatan';
                $sesi = $cohortConflict->title ?? ($cohortConflict->course->title ?? 'sesi lain');
                $jam = $cohortConflict->waktu_mulai->timezone('Asia/Makassar')->format('d/m/Y H:i')
                    .' - '.$cohortConflict->waktu_selesai->timezone('Asia/Makassar')->format('H:i').' WITA';
                $messages[] = "Bentrok jadwal angkatan ({$cohortName}) dengan {$sesi} pada {$jam}.";
            }
        }

        return [
            'has_conflict' => $messages !== [],
            'facility_conflict' => $facilityConflict,
            'dosen_conflict' => $dosenConflict,
            'cohort_conflict' => $cohortConflict,
            'messages' => $messages,
        ];
    }

    /**
     * Memeriksa bentrok antar kandidat jadwal dalam satu batch staging import.
     *
     * @param  list<array{waktu_mulai: string, waktu_selesai: string, facility_id: ?int, dosen_id: ?int, cohort_label: string}>  $existingCandidates
     * @return list<string>
     */
    public function checkInMemoryConflict(
        CarbonInterface $waktuMulai,
        CarbonInterface $waktuSelesai,
        ?int $facilityId,
        ?int $dosenId,
        array $existingCandidates,
        ?string $cohortLabel = null,
    ): array {
        $messages = [];

        foreach ($existingCandidates as $candidate) {
            $candStart = CarbonImmutable::parse($candidate['waktu_mulai'], 'Asia/Makassar');
            $candEnd = CarbonImmutable::parse($candidate['waktu_selesai'], 'Asia/Makassar');

            $overlaps = $candStart->lt($waktuSelesai) && $candEnd->gt($waktuMulai);

            if (! $overlaps) {
                continue;
            }

            if ($facilityId !== null && $candidate['facility_id'] === $facilityId) {
                $messages[] = "Bentrok fasilitas dalam berkas impor dengan {$candidate['cohort_label']} ({$candStart->format('d/m/Y H:i')} WITA).";
            }

            if ($dosenId !== null && $candidate['dosen_id'] === $dosenId) {
                $messages[] = "Bentrok jadwal dosen dalam berkas impor dengan {$candidate['cohort_label']} ({$candStart->format('d/m/Y H:i')} WITA).";
            }

            if ($cohortLabel !== null && $candidate['cohort_label'] === $cohortLabel) {
                $messages[] = "Bentrok jadwal angkatan dalam berkas impor untuk {$cohortLabel} ({$candStart->format('d/m/Y H:i')} WITA).";
            }
        }

        return array_values(array_unique($messages));
    }
}
