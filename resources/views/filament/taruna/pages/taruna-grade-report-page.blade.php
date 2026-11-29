<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header Card --}}
        <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#E5EEFF] text-[#001026] dark:bg-[#FFC665]/15 dark:text-[#FFC665] mb-2">
                        STCW 1978 &bull; Non-Revalidasi &bull; Ditjen Hubla
                    </div>
                    <h3 class="font-display text-lg font-bold text-[#001026] dark:text-white flex items-center gap-2">
                        <svg class="w-6 h-6 text-[#395F95] dark:text-[#FFC665] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                        </svg>
                        <span>Transkrip Nilai Akademik &amp; Evaluasi Keterampilan DKP</span>
                    </h3>
                    <p class="text-sm text-[#44474E] dark:text-[#94B8E8] mt-1">
                        Kompilasi nilai resmi berdasarkan bobot penilaian dinamis dan batas nilai kelulusan (<em>passing grade</em>) masing-masing mata pelajaran sesuai standar STCW Poltekpel Barombong.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse ($this->grades as $grade)
                @php
                    $wTeori = $grade->course?->bobot_teori_kuis ?? 30;
                    $wPraktik = $grade->course?->bobot_praktik ?? 30;
                    $wUjian = $grade->course?->bobot_ujian_akhir ?? 40;
                    $passingGrade = $grade->course?->passing_grade ?? 70.00;
                @endphp
                <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0E223D] p-6 shadow-sm space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#FFC665] mb-1.5">
                                {{ $grade->cohort?->trainingProgram?->code }} &bull; {{ $grade->cohort?->name }}
                            </span>
                            <h4 class="font-display text-base font-bold text-[#001026] dark:text-white">
                                {{ $grade->course?->title }}
                            </h4>
                            <p class="text-xs text-[#44474E] dark:text-[#94B8E8] mt-0.5 tabular-nums">
                                Passing Grade: <strong class="font-mono text-[#0B1C30] dark:text-white">{{ number_format((float) $passingGrade, 2) }}</strong>
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            @if ($grade->is_passed)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30">
                                    LULUS
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                                    BELUM LULUS
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Scores Breakdown --}}
                    <div class="grid grid-cols-3 gap-2.5 pt-3 border-t border-[#E5EEFF] dark:border-[#1E3555] text-center tabular-nums">
                        <div class="rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/60 dark:border-[#1E3555] p-2.5">
                            <div class="text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Teori ({{ $wTeori }}%)</div>
                            <div class="text-base font-bold font-mono text-[#001026] dark:text-white mt-0.5">
                                {{ number_format((float) $grade->theory_score, 1) }}
                            </div>
                        </div>
                        <div class="rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/60 dark:border-[#1E3555] p-2.5">
                            <div class="text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Praktik ({{ $wPraktik }}%)</div>
                            <div class="text-base font-bold font-mono text-[#001026] dark:text-white mt-0.5">
                                {{ number_format((float) $grade->practical_score, 1) }}
                            </div>
                        </div>
                        <div class="rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/60 dark:border-[#1E3555] p-2.5">
                            <div class="text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Ujian Akhir ({{ $wUjian }}%)</div>
                            <div class="text-base font-bold font-mono text-[#001026] dark:text-white mt-0.5">
                                {{ number_format((float) $grade->final_exam_score, 1) }}
                            </div>
                        </div>
                    </div>

                    {{-- Final Score & Formal Print Actions --}}
                    <div class="pt-3 border-t border-[#E5EEFF] dark:border-[#1E3555] space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-[#44474E] dark:text-[#94B8E8]">Nilai Akhir Terhitung:</span>
                            <span class="text-2xl font-black font-mono tabular-nums text-[#0B2545] dark:text-[#FFC665]">
                                {{ number_format((float) $grade->final_score, 2) }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a
                                href="{{ route('report.assessment.print', $grade) }}"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-[#0B2545] hover:bg-[#134074] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors"
                            >
                                <span>Cetak Berita Acara A4</span>
                            </a>
                            @if ($grade->cohort !== null)
                                <a
                                    href="{{ route('report.logbook.print', $grade->cohort) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-[#E5EEFF] hover:bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#D6E3FC] dark:border dark:border-[#1E3555] transition-colors"
                                >
                                    <span>Cetak Logbook Angkatan A4</span>
                                </a>
                            @endif
                            @if ($grade->cohort !== null && $grade->course !== null)
                                <a
                                    href="{{ \App\Filament\Taruna\Pages\CourseLearningPage::getUrl(['selectedCohortId' => $grade->cohort_id, 'selectedCourseId' => $grade->course_id], panel: 'taruna') }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-[#EFF4FF] hover:bg-[#DCE9FF] text-[#134074] dark:bg-[#071426] dark:text-[#FFC665] dark:border dark:border-[#1E3555] transition-colors"
                                >
                                    <span>Buka Modul Belajar</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-2 rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-8 text-center text-[#44474E] dark:text-[#94B8E8]">
                    Belum ada rekaman nilai evaluasi yang tercatat untuk akun Anda.
                </div>
            @endforelse
        </div>

        {{-- Feature Toggle: Document Checklist & Graduation Readiness Card --}}
        @if (\App\Models\SystemSetting::isFeatureEnabled('status_kelulusan_dan_kesiapan_dokumen'))
            @php
                $docs = $this->documents;
                $verifiedDocsCount = $docs->where('is_verified', true)->count();
                $totalDocsCount = $docs->count();
                $allCoursesPassed = $this->grades->isNotEmpty() && $this->grades->every(fn ($g) => (bool) $g->is_passed);
                $isFullyReady = $allCoursesPassed && ($totalDocsCount > 0 && $verifiedDocsCount === $totalDocsCount);
            @endphp
            <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#E5EEFF] dark:border-[#1E3555]">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-primary-700 text-white dark:bg-[#FFC665] dark:text-slate-900 mb-1">
                            Verifikasi Kelayakan &amp; Kesiapan Dokumen STCW
                        </span>
                        <h3 class="font-display text-base font-bold text-[#001026] dark:text-white">
                            Status Verifikasi Berkas Administrasi &amp; Kesiapan Sertifikat Kelulusan
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Penerbitan Sertifikat DKP membutuhkan kelulusan seluruh mata pelajaran dan verifikasi berkas oleh Bagian Akademik.
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        @if ($isFullyReady)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                &check; SIAP PENERBITAN SERTIFIKAT DKP
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                DALAM PROSES VERIFIKASI
                            </span>
                        @endif
                    </div>
                </div>

                @if ($docs->isEmpty())
                    <div class="p-4 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] text-xs text-slate-600 dark:text-slate-400 text-center">
                        Belum ada dokumen yang dicatat atau diunggah untuk akun Anda. Silakan hubungi loket Bagian Akademik Poltekpel Barombong.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                            <thead class="bg-slate-50 dark:bg-slate-900/50 uppercase font-semibold text-slate-600 dark:text-slate-400 text-[10px]">
                                <tr>
                                    <th class="px-3 py-2">Jenis Dokumen Persyaratan</th>
                                    <th class="px-3 py-2">Angkatan Diklat</th>
                                    <th class="px-3 py-2 text-center">Status Verifikasi</th>
                                    <th class="px-3 py-2">Waktu &amp; Verifikator</th>
                                    <th class="px-3 py-2">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($docs as $doc)
                                    <tr>
                                        <td class="px-3 py-2.5 font-bold text-slate-900 dark:text-white">
                                            {{ $doc->document_name }}
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-400">
                                            {{ $doc->cohort?->name ?? '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            @if ($doc->is_verified)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                    Absah / Diverifikasi
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300">
                                                    Belum Terverifikasi
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $doc->verified_at ? $doc->verified_at->translatedFormat('d M Y, H:i') : '-' }}
                                            @if ($doc->verifier)
                                                <div class="text-[10px] text-slate-400">Oleh: {{ $doc->verifier->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-[11px] text-slate-600 dark:text-slate-300">
                                            {{ $doc->notes ?: '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
