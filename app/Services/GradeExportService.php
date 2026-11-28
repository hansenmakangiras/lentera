<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CourseGrade;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

final class GradeExportService
{
    /**
     * @param  list<int>|null  $allowedCourseIds
     */
    public function exportCourseGrades(?int $cohortId = null, ?int $courseId = null, ?array $allowedCourseIds = null): string
    {
        $tempPath = storage_path('app/private/rekap_nilai_lentera_'.now()->format('Ymd_His').'.xlsx');
        $dir = dirname($tempPath);

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $grades = CourseGrade::query()
            ->with(['cohort.trainingProgram', 'course', 'taruna'])
            ->when($allowedCourseIds !== null, fn (Builder $q) => $q->whereIn('course_id', $allowedCourseIds))
            ->when($cohortId !== null, fn (Builder $q) => $q->where('cohort_id', $cohortId))
            ->when($courseId !== null, fn (Builder $q) => $q->where('course_id', $courseId))
            ->orderBy('cohort_id')
            ->orderBy('course_id')
            ->orderByDesc('final_score')
            ->get();

        $writer = new Writer;
        $writer->openToFile($tempPath);
        $writer->getCurrentSheet()->setName('Rekap Nilai DKP');

        $writer->addRow(Row::fromValues([
            'Kode DKP',
            'Nama Angkatan',
            'Kode Mata Pelajaran',
            'Mata Pelajaran',
            'NIT / NRP',
            'Nama Taruna / Catar(i)',
            'Email',
            'Nilai Teori & Kuis',
            'Nilai Praktik',
            'Nilai Ujian Akhir',
            'Nilai Akhir',
            'Status Kelulusan',
            'Waktu Hitung (WITA)',
        ]));

        foreach ($grades as $grade) {
            $formattedCalculatedAt = $grade->calculated_at !== null
                ? $grade->calculated_at->timezone('Asia/Makassar')->format('d/m/Y H:i').' WITA'
                : '-';

            $writer->addRow(Row::fromValues([
                $grade->cohort?->trainingProgram?->code ?? '-',
                $grade->cohort?->name ?? '-',
                $grade->course?->code ?? '-',
                $grade->course?->title ?? '-',
                $grade->taruna?->identity_number ?? '-',
                $grade->taruna?->name ?? '-',
                $grade->taruna?->email ?? '-',
                (float) ($grade->teori_kuis_score ?? 0),
                (float) ($grade->praktik_score ?? 0),
                (float) ($grade->ujian_akhir_score ?? 0),
                (float) ($grade->final_score ?? 0),
                ($grade->is_passed ?? false) ? 'LULUS' : 'BELUM LULUS',
                $formattedCalculatedAt,
            ]));
        }

        $writer->close();

        return $tempPath;
    }
}
