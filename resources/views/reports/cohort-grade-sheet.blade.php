<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Nilai Kolektif — {{ $cohort->name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo2-light-fav.png') }}" media="(prefers-color-scheme: light)">
    <link rel="icon" type="image/png" href="{{ asset('images/logo2-dark-fav.png') }}" media="(prefers-color-scheme: dark)">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <style>
        @media print {
            body { background: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 12mm 15mm; }
        }
    </style>
</head>
<body class="bg-[#F8F9FF] text-[#0B1C30] font-sans antialiased">
    @php
        $docNumber = sprintf(
            'REKAP/DKP-%s/%s/%04d',
            strtoupper((string) ($program?->code ?? 'UMUM')),
            $printedAtWita->format('Y'),
            $cohort->id
        );
        $totalTaruna = $tarunas->count();
        $totalCourses = $courses->count();
        $allPassedCount = 0;
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        {{-- Screen-Only Floating Print Control Bar --}}
        <div class="no-print mb-6 p-4 rounded-xl bg-white border border-[#DCE9FF] shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a
                    href="{{ url()->previous() }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#C4C6CF] hover:bg-[#EFF4FF] text-xs font-semibold text-[#0B1C30] transition-colors"
                >
                    &larr; Kembali ke Rekap Nilai
                </a>
                <span class="text-xs text-[#44474E]">
                    Format Cetak: <strong>A4 Lanskap Resmi Poltekpel Barombong</strong>
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0B2545] hover:bg-[#001026] text-white text-xs font-bold shadow-sm transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak / Simpan PDF (Ctrl+P)</span>
                </button>
            </div>
        </div>

        {{-- Printable Landscape Sheet Container --}}
        <article class="bg-white text-[#0B1C30] p-8 md:p-10 shadow-xl rounded-xl border border-[#DCE9FF] print:border-0 print:shadow-none print:p-0">
            {{-- Kop Surat Kedinasan --}}
            <header class="relative flex flex-col mb-4">
                <div class="flex items-center justify-between gap-4 pb-2">
                    <div class="w-24 shrink-0 flex items-center justify-start">
                        <img src="{{ asset('images/logo2-light.png') }}" alt="LENTERA Poltekpel Barombong" class="h-14 w-auto object-contain">
                    </div>
                    <div class="flex-1 text-center px-2">
                        <div class="font-display text-xs font-bold tracking-wider uppercase text-[#0B1C30]">Kementerian Perhubungan</div>
                        <div class="font-display text-sm font-extrabold tracking-wide uppercase text-[#0B1C30]">Direktorat Jenderal Perhubungan Laut</div>
                        <div class="text-[11px] font-bold uppercase text-[#44474E]">Badan Pengembangan Sumber Daya Manusia Perhubungan</div>
                        <h2 class="font-display text-base font-extrabold text-[#0B2545] tracking-wider uppercase mt-0.5">
                            Politeknik Pelayaran Barombong
                        </h2>
                        <p class="text-[10px] text-[#44474E] leading-tight mt-0.5">
                            Jl. Permandian Alam No. 1 Barombong, Kec. Tamalate, Kota Makassar, Sulawesi Selatan 90225
                        </p>
                    </div>
                    <div class="w-24 shrink-0 flex flex-col items-center justify-center rounded-lg bg-[#EFF4FF] border border-[#DCE9FF] p-2 text-center">
                        <span class="text-[10px] font-extrabold text-[#001026]">STCW / IMO</span>
                        <span class="text-[8px] font-mono text-[#395F95] mt-0.5">Non-Revalidasi</span>
                        <span class="text-[8px] font-bold text-[#AE860D] mt-0.5">WITA UTC+8</span>
                    </div>
                </div>
                <div class="w-full flex flex-col gap-[2px] mt-1">
                    <div class="w-full h-[3px] bg-[#001026]"></div>
                    <div class="w-full h-[1px] bg-[#001026]"></div>
                </div>
            </header>

            {{-- Judul Dokumen --}}
            <section class="text-center mb-4">
                <h1 class="font-display text-base font-black uppercase tracking-wider text-[#0B2545]">
                    Daftar Rekapitulasi Nilai Kolektif Taruna / Peserta Diklat
                </h1>
                <p class="text-xs font-bold uppercase text-[#395F95] tracking-wide mt-0.5">
                    {{ $program?->name ?? 'Diklat Keterampilan Pelaut' }} ({{ $program?->code ?? 'DKP' }}) &bull; {{ $cohort->name }}
                </p>
                <div class="text-[10px] text-[#44474E] mt-1">
                    Acuan Standar: {{ $program?->stcw_reference ?? 'STCW 1978 Amandemen' }} &bull; IMO Model Course {{ $program?->imo_model_course ?? '-' }} | No: <span class="font-mono font-bold">{{ $docNumber }}</span>
                </div>
            </section>

            {{-- Collective Grade Table --}}
            <div class="overflow-x-auto mb-6">
                <table class="w-full text-left text-[11px] border-collapse border border-slate-300 tabular-nums">
                    <thead class="bg-[#EFF4FF] text-[#001026] uppercase font-bold text-[10px]">
                        <tr>
                            <th class="border border-slate-300 px-2 py-2 text-center w-8">No</th>
                            <th class="border border-slate-300 px-3 py-2 w-28">NIT</th>
                            <th class="border border-slate-300 px-3 py-2 min-w-[160px]">Nama Lengkap Taruna</th>
                            @foreach ($courses as $c)
                                <th class="border border-slate-300 px-2 py-2 text-center" title="{{ $c->title }}">
                                    <div>{{ $c->code }}</div>
                                    <div class="text-[8px] font-normal text-slate-500">KKM {{ number_format((float) $c->passing_grade, 0) }}</div>
                                </th>
                            @endforeach
                            <th class="border border-slate-300 px-2 py-2 text-center w-16">Rata-rata</th>
                            <th class="border border-slate-300 px-3 py-2 text-center w-28">Status Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($tarunas as $idx => $taruna)
                            @php
                                $userGrades = $grades->get($taruna->id, collect());
                                $userScores = [];
                                $isAllPassed = true;

                                foreach ($courses as $c) {
                                    $g = $userGrades->firstWhere('course_id', $c->id);
                                    if ($g && $g->final_score !== null) {
                                        $userScores[] = (float) $g->final_score;
                                        if (! $g->is_passed) {
                                            $isAllPassed = false;
                                        }
                                    } else {
                                        $isAllPassed = false;
                                    }
                                }

                                $avgScore = count($userScores) > 0 ? round(array_sum($userScores) / count($userScores), 2) : 0;
                                if ($isAllPassed && count($userScores) === $totalCourses && $totalCourses > 0) {
                                    $allPassedCount++;
                                }
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-bold">{{ $idx + 1 }}</td>
                                <td class="border border-slate-300 px-3 py-1.5 font-mono text-[10px]">{{ $taruna->identity_number ?: '-' }}</td>
                                <td class="border border-slate-300 px-3 py-1.5 font-semibold text-slate-900">{{ $taruna->name }}</td>
                                @foreach ($courses as $c)
                                    @php $cg = $userGrades->firstWhere('course_id', $c->id); @endphp
                                    <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">
                                        @if ($cg && $cg->final_score !== null)
                                            <span class="{{ $cg->is_passed ? 'text-slate-900 font-bold' : 'text-rose-600 font-bold' }}">
                                                {{ number_format((float) $cg->final_score, 1) }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-mono font-bold">
                                    {{ count($userScores) > 0 ? number_format($avgScore, 1) : '-' }}
                                </td>
                                <td class="border border-slate-300 px-3 py-1.5 text-center font-bold text-[10px]">
                                    @if ($isAllPassed && count($userScores) === $totalCourses && $totalCourses > 0)
                                        <span class="text-emerald-700">LULUS</span>
                                    @elseif (count($userScores) > 0)
                                        <span class="text-rose-600">BELUM LULUS</span>
                                    @else
                                        <span class="text-slate-400">BELUM EVALUASI</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 5 + $totalCourses }}" class="border border-slate-300 px-4 py-6 text-center text-slate-500">
                                    Belum ada taruna yang terdaftar pada angkatan diklat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Summary & Statistics Box --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3.5 bg-[#EFF4FF] rounded-lg border border-[#DCE9FF] mb-6 text-xs tabular-nums">
                <div>
                    <span class="block text-[10px] text-[#44474E] font-semibold">Total Peserta Terdaftar:</span>
                    <span class="font-bold text-[#001026] text-sm">{{ $totalTaruna }} Taruna</span>
                </div>
                <div>
                    <span class="block text-[10px] text-[#44474E] font-semibold">Total Mata Pelajaran:</span>
                    <span class="font-bold text-[#001026] text-sm">{{ $totalCourses }} Modul DKP</span>
                </div>
                <div>
                    <span class="block text-[10px] text-[#44474E] font-semibold">Peserta Lulus Penuh:</span>
                    <span class="font-bold text-emerald-700 text-sm">{{ $allPassedCount }} Taruna</span>
                </div>
                <div>
                    <span class="block text-[10px] text-[#44474E] font-semibold">Persentase Kelulusan Angkatan:</span>
                    <span class="font-bold text-[#395F95] text-sm">
                        {{ $totalTaruna > 0 ? round(($allPassedCount / $totalTaruna) * 100, 1) : 0 }}%
                    </span>
                </div>
            </div>

            {{-- Official Signatures Block --}}
            <div class="grid grid-cols-2 gap-8 pt-4 text-xs">
                <div class="text-center space-y-16">
                    <div>
                        <div class="text-[11px] font-semibold text-[#44474E]">Mengetahui,</div>
                        <div class="font-bold text-[#001026]">Ketua Jurusan / Koordinator Diklat DKP</div>
                    </div>
                    <div>
                        <div class="font-bold text-[#001026] underline tracking-wide">Capt. Hendra Wijaya, S.S.T.Pel., M.Si.</div>
                        <div class="text-[10px] font-mono text-[#44474E]">NIP. 19780512 200212 1 002</div>
                    </div>
                </div>

                <div class="text-center space-y-16">
                    <div>
                        <div class="text-[11px] font-semibold text-[#44474E]">Barombong, {{ $printedAtWita->translatedFormat('d F Y') }}</div>
                        <div class="font-bold text-[#001026]">Pembantu Direktur I Bidang Akademik</div>
                    </div>
                    <div>
                        <div class="font-bold text-[#001026] underline tracking-wide">Dr. Ir. H. Syamsuddin, M.Mar.E.</div>
                        <div class="text-[10px] font-mono text-[#44474E]">NIP. 19690315 199803 1 001</div>
                    </div>
                </div>
            </div>
        </article>
    </div>
</body>
</html>
