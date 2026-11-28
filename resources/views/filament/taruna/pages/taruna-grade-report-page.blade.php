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
    </div>
</x-filament-panels::page>
