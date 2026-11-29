<?php

declare(strict_types=1);

use App\Http\Controllers\FormalReportPrintController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\SubmissionDownloadController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('home');

Route::middleware('auth')->group(function (): void {
    Route::get('/submissions/practice/{practiceSubmission}/download', [SubmissionDownloadController::class, 'practice'])
        ->name('submission.practice.download');
    Route::get('/submissions/final-exam/{finalExamAttempt}/download', [SubmissionDownloadController::class, 'finalExam'])
        ->name('submission.final-exam.download');

    Route::get('/taruna/cetak/penilaian/{courseGrade}', [FormalReportPrintController::class, 'assessmentSheet'])
        ->name('report.assessment.print');
    Route::get('/taruna/cetak/logbook/{cohort}', [FormalReportPrintController::class, 'logbookSummary'])
        ->name('report.logbook.print');
    Route::get('/admin/cetak/rekap-nilai-kolektif/{cohort}', [FormalReportPrintController::class, 'cohortGradeSheet'])
        ->name('report.cohort.grades.print');
});
