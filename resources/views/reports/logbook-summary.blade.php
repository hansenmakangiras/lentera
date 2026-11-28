<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Logbook Rekapitulasi Modul DKP — {{ $cohort->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo2-light-fav.png') }}" media="(prefers-color-scheme: light)">
    <link rel="icon" type="image/png" href="{{ asset('images/logo2-dark-fav.png') }}" media="(prefers-color-scheme: dark)">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="bg-[#F8F9FF] text-[#0B1C30] font-sans antialiased">
    @php
        $program = $cohort->trainingProgram;
        $totalModules = $moduleRows->count();
        $passedModules = $moduleRows->filter(fn (array $row): bool => $row['is_passed'] === true)->count();
        $totalJp = (int) $courses->sum('jp');
        $avgFinalScore = $courseGrades->isNotEmpty()
            ? (float) $courseGrades->avg(fn ($g) => (float) ($g->final_score ?? 0))
            : 0.0;
        $printedAtWita = now('Asia/Makassar');
        $logbookReg = sprintf(
            'LB-%s/BRB/%s/%04d',
            strtoupper((string) ($program?->code ?? 'DKP')),
            $printedAtWita->format('Y'),
            ($cohort->id * 101) + $taruna->id
        );
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6">
        {{-- Screen-Only Action Bar --}}
        <div class="sticky top-4 z-30 bg-white/95 backdrop-blur-md border border-[#DCE9FF] px-5 py-3 shadow-md mb-6 rounded-xl flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div class="flex items-center gap-3">
                <a
                    href="{{ url('/taruna/taruna-grade-report-page') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#E5EEFF] hover:bg-[#DCE9FF] text-[#001026] text-xs font-bold transition-colors"
                >
                    <span>&larr;</span>
                    <span>Kembali ke Transkrip</span>
                </a>
                <div class="hidden sm:flex items-center gap-2 text-xs text-[#44474E]">
                    <span class="w-2 h-2 rounded-full bg-[#C59B27]"></span>
                    <span>Pratinjau Cetak Logbook Rekapitulasi Modul DKP A4 (WITA)</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded bg-[#EFF4FF] text-[11px] font-mono font-semibold text-[#44474E]">
                    ISO 216 A4 (210 &times; 297 mm)
                </span>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#001026] hover:bg-[#0B2545] text-white text-xs font-bold shadow-sm transition-colors cursor-pointer"
                >
                    <span>Cetak Logbook (Ctrl+P)</span>
                </button>
            </div>
        </div>

        {{-- A4 Logbook Document --}}
        <article class="max-w-[860px] mx-auto bg-white text-[#0B1C30] p-6 sm:p-10 md:p-12 shadow-xl rounded-xl border border-[#DCE9FF] print:border-0 print:shadow-none print:p-0 relative">
            {{-- Kop Surat --}}
            <header class="flex items-center justify-between gap-4 pb-3">
                <div class="w-24 shrink-0">
                    <img src="{{ asset('images/logo2-light.png') }}" alt="LENTERA Poltekpel Barombong" class="h-14 w-auto object-contain">
                </div>
                <div class="flex-1 text-center px-2">
                    <p class="font-display text-xs uppercase tracking-wider text-[#001026] font-bold">Kementerian Perhubungan</p>
                    <p class="font-display text-xs uppercase tracking-wide text-[#0B1C30] font-semibold">Direktorat Jenderal Perhubungan Laut</p>
                    <p class="text-[10px] uppercase text-[#44474E] font-bold">Badan Pengembangan Sumber Daya Manusia Perhubungan</p>
                    <h1 class="font-display text-base sm:text-lg font-extrabold text-[#0B2545] tracking-tight mt-0.5 uppercase">
                        Politeknik Pelayaran Barombong
                    </h1>
                    <p class="text-[10px] text-[#44474E] mt-1">
                        Jl. Permandian Alam No. 1 Barombong, Kec. Tamalate, Kota Makassar, Sulawesi Selatan 90225
                    </p>
                </div>
                <div class="w-24 shrink-0 flex flex-col items-center justify-center p-2 bg-[#EFF4FF] border border-[#DCE9FF] rounded-lg text-center">
                    <span class="text-[10px] font-bold text-[#001026]">STCW / IMO</span>
                    <span class="text-[8px] text-[#395F95]">{{ $program?->code ?? 'DKP' }}</span>
                    <span class="text-[8px] text-[#44474E]">WITA UTC+8</span>
                </div>
            </header>

            <div class="w-full flex flex-col gap-[2px] mb-5">
                <div class="w-full h-[2.5px] bg-[#001026]"></div>
                <div class="w-full h-[1px] bg-[#001026]"></div>
            </div>

            <div class="text-center mb-4">
                <h2 class="font-display text-base font-bold text-[#001026] uppercase tracking-tight">
                    Logbook Rekapitulasi Pelaksanaan Pembelajaran &amp; Praktik Taruna
                </h2>
                <p class="text-xs font-bold text-[#395F95] tracking-wide uppercase mt-0.5">
                    Program DKP: {{ $program?->name ?? '-' }} ({{ $cohort->name }})
                </p>
                <p class="text-[10px] italic text-[#44474E] mt-0.5">
                    Standar {{ $program?->stcw_reference ?? 'STCW 1978' }} &bull; IMO Model Course {{ $program?->imo_model_course ?? '-' }} &bull; Non-Revalidasi Murni
                </p>
            </div>

            {{-- Metadata Strip --}}
            <div class="bg-[#EFF4FF] border border-[#DCE9FF] rounded-lg p-3 mb-5 flex flex-wrap items-center justify-between gap-2 text-[11px] tabular-nums">
                <div>
                    <span class="text-[#44474E] uppercase">No. Registrasi:</span>
                    <span class="font-mono font-bold text-[#001026]">{{ $logbookReg }}</span>
                </div>
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $totalModules > 0 && $passedModules === $totalModules ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#DCE9FF] text-[#001026]' }}">
                        {{ $passedModules }} / {{ $totalModules }} Sub-Topik Lulus
                    </span>
                </div>
                <div>
                    <span class="text-[#44474E] uppercase">Periode:</span>
                    <span class="font-bold text-[#001026]">
                        {{ $cohort->tanggal_mulai?->format('d M Y') ?? '-' }} &ndash; {{ $cohort->tanggal_selesai?->format('d M Y') ?? '-' }}
                    </span>
                </div>
            </div>

            {{-- Bagian I: Identitas Taruna --}}
            <section class="mb-5">
                <div class="bg-[#001026] text-white px-3 py-1.5 rounded-t-lg flex items-center justify-between">
                    <h3 class="text-[11px] uppercase tracking-wider font-bold">I. Identitas Peserta Diklat Keterampilan Pelaut</h3>
                    <span class="text-[10px] font-mono text-[#B1C7F0]">{{ $cohort->code }}</span>
                </div>
                <div class="border border-t-0 border-[#DCE9FF] p-3.5 rounded-b-lg grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-[#44474E]">Nama Lengkap Taruna</span>
                        <span class="font-bold text-[#001026]">{{ $taruna->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#44474E]">Nomor Induk Taruna (NIT)</span>
                        <span class="font-mono font-bold text-[#001026] tabular-nums">{{ $taruna->identity_number ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#44474E]">Unit / Pangkat / Jurusan</span>
                        <span class="font-medium">{{ $taruna->rank_or_unit ?: 'Taruna Diklat Poltekpel' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#44474E]">Total Beban Kurikulum</span>
                        <span class="font-mono font-bold tabular-nums">{{ $totalJp }} JP ({{ $courses->count() }} Mata Pelajaran)</span>
                    </div>
                </div>
            </section>

            {{-- Bagian II: Matriks Rekapitulasi Modul & Praktik --}}
            <section class="mb-5">
                <div class="bg-[#001026] text-white px-3 py-1.5 rounded-t-lg flex items-center justify-between">
                    <h3 class="text-[11px] uppercase tracking-wider font-bold">II. Matriks Rekapitulasi Sub-Topik, Kuis &amp; Praktik</h3>
                    <span class="text-[10px] font-mono text-[#B1C7F0]">WITA (Asia/Makassar)</span>
                </div>
                <div class="overflow-x-auto border border-t-0 border-[#DCE9FF] rounded-b-lg">
                    <table class="w-full text-left text-[11px] border-collapse tabular-nums">
                        <thead>
                            <tr class="bg-[#EFF4FF] text-[#001026] text-[10px] uppercase tracking-wider border-b border-[#DCE9FF]">
                                <th class="p-2 text-center w-8">No</th>
                                <th class="p-2">Mata Pelajaran &amp; Sub-Topik</th>
                                <th class="p-2 w-32">Fasilitas / Jadwal</th>
                                <th class="p-2 text-center w-20">Skor Kuis</th>
                                <th class="p-2 text-center w-20">Skor Praktik</th>
                                <th class="p-2 text-center w-24">Status</th>
                                <th class="p-2 w-28">Instruktur</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5EEFF]">
                            @forelse ($moduleRows as $idx => $row)
                                @php
                                    $course = $row['course'];
                                    $subTopic = $row['sub_topic'];
                                    $sched = $row['schedule'];
                                    $quizAttempt = $row['latest_quiz_attempt'];
                                    $practice = $row['latest_practice'];
                                @endphp
                                <tr class="{{ $idx % 2 === 1 ? 'bg-[#EFF4FF]/40' : 'bg-white' }}">
                                    <td class="p-2 text-center font-bold text-[#44474E]">{{ $idx + 1 }}</td>
                                    <td class="p-2">
                                        <span class="text-[10px] font-mono font-bold text-[#395F95]">[{{ $course->code }}] {{ $course->title }}</span>
                                        <div class="font-bold text-[#001026]">{{ $subTopic->title }}</div>
                                    </td>
                                    <td class="p-2 text-[10px]">
                                        <div>{{ $sched?->facility?->name ?? 'Kampus Barombong' }}</div>
                                        @if ($sched?->waktu_mulai)
                                            <div class="font-mono text-[#44474E]">
                                                {{ \Carbon\CarbonImmutable::parse($sched->waktu_mulai)->setTimezone('Asia/Makassar')->format('d M H:i') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="p-2 text-center font-mono font-bold">
                                        {{ $quizAttempt?->total_score !== null ? number_format((float) $quizAttempt->total_score, 1) : '—' }}
                                    </td>
                                    <td class="p-2 text-center font-mono font-bold">
                                        {{ $practice?->score !== null ? number_format((float) $practice->score, 1) : ($subTopic->has_mandatory_practice ? 'Menunggu' : '—') }}
                                    </td>
                                    <td class="p-2 text-center">
                                        <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $row['is_passed'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#DCE9FF] text-[#001026]' }}">
                                            {{ $row['is_passed'] ? 'Selesai' : $row['status']->getLabel() }}
                                        </span>
                                    </td>
                                    <td class="p-2 text-[10px]">
                                        {{ $practice?->grader?->name ?? $sched?->dosen?->name ?? ($course->lecturers->first()?->name ?? '-') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-4 text-center text-[#44474E]">Belum ada sub-topik kurikulum terdaftar untuk angkatan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-[#DCE9FF]/60 border-t-2 border-[#001026] font-bold text-[11px]">
                                <td colspan="3" class="p-2.5 text-right uppercase">Ringkasan Kelulusan Modul &amp; Rata-Rata Nilai:</td>
                                <td class="p-2.5 text-center font-mono text-[#001026]">{{ $passedModules }}/{{ $totalModules }}</td>
                                <td class="p-2.5 text-center font-mono text-[#001026]">{{ number_format($avgFinalScore, 2) }}</td>
                                <td colspan="2" class="p-2.5 text-left uppercase text-[10px] text-[#395F95]">
                                    {{ $totalModules > 0 && $passedModules === $totalModules ? 'LENGKAP & MEMENUHI SYARAT' : 'DALAM PROSES DIKLAT' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            {{-- Footer Verifikasi --}}
            <footer class="mt-6 pt-4 border-t border-[#DCE9FF] flex flex-col sm:flex-row items-center justify-between gap-3 text-[10px] text-[#44474E]">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-[#EFF4FF] border border-[#DCE9FF] p-1 rounded shrink-0">
                        <svg class="w-full h-full text-[#001026]" fill="currentColor" viewBox="0 0 100 100">
                            <rect height="30" width="30" x="0" y="0" />
                            <rect fill="white" height="20" width="20" x="5" y="5" />
                            <rect height="10" width="10" x="10" y="10" />
                            <rect height="30" width="30" x="70" y="0" />
                            <rect fill="white" height="20" width="20" x="75" y="5" />
                            <rect height="10" width="10" x="80" y="10" />
                            <rect height="30" width="30" x="0" y="70" />
                            <rect fill="white" height="20" width="20" x="5" y="75" />
                            <rect height="10" width="10" x="10" y="80" />
                            <rect height="14" width="14" x="42" y="42" />
                            <rect height="12" width="12" x="70" y="50" />
                        </svg>
                    </div>
                    <div>
                        <p class="font-bold text-[#001026]">OTENTIKASI LOGBOOK ELEKTRONIK TERINTEGRASI LENTERA</p>
                        <p class="font-mono">No. Logbook: <strong>{{ $logbookReg }}</strong></p>
                        <p class="text-[9px]">Dicetak pada {{ $printedAtWita->format('d M Y H:i') }} WITA &bull; Poltekpel Barombong Makassar</p>
                    </div>
                </div>
                <div class="text-right font-mono text-[9px]">
                    <p>ISO 216 A4 (210&times;297mm)</p>
                    <p class="font-semibold text-[#001026]">Dokumen Resmi DKP</p>
                </div>
            </footer>
        </article>
    </div>
</body>
</html>
