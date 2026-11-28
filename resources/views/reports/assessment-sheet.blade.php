<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lembar Penilaian Resmi DKP — {{ $courseGrade->course?->title ?? 'LENTERA' }}</title>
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
        $cohort = $courseGrade->cohort;
        $program = $cohort?->trainingProgram;
        $course = $courseGrade->course;
        $taruna = $courseGrade->taruna;

        $wTeori = (int) ($course?->bobot_teori_kuis ?? 30);
        $wPraktik = (int) ($course?->bobot_praktik ?? 30);
        $wUjian = (int) ($course?->bobot_ujian_akhir ?? 40);
        $passingGrade = (float) ($course?->passing_grade ?? 70.00);

        $teoriScore = (float) ($courseGrade->teori_kuis_score ?? 0);
        $praktikScore = (float) ($courseGrade->praktik_score ?? 0);
        $ujianScore = (float) ($courseGrade->ujian_akhir_score ?? 0);
        $finalScore = (float) ($courseGrade->final_score ?? 0);

        $weightedTeori = round($teoriScore * ($wTeori / 100), 2);
        $weightedPraktik = round($praktikScore * ($wPraktik / 100), 2);
        $weightedUjian = round($ujianScore * ($wUjian / 100), 2);

        $gradeLetter = match (true) {
            $finalScore >= 85 => 'GRADE A (SANGAT MEMUASKAN)',
            $finalScore >= 75 => 'GRADE B+ (MEMUASKAN)',
            $finalScore >= $passingGrade => 'GRADE B (KOMPETEN)',
            default => 'BELUM KOMPETEN',
        };

        $assessor = $course?->lecturers->first() ?? $latestExamAttempt?->grader;
        $printedAtWita = ($courseGrade->calculated_at ?? now())->copy()->setTimezone('Asia/Makassar');
        $docNumber = sprintf(
            'BA-NILAI/DKP-%s/%s/%04d',
            strtoupper((string) ($program?->code ?? 'UMUM')),
            $printedAtWita->format('Y'),
            $courseGrade->id
        );
        $validationCode = sprintf(
            'HUBLA-VAL-%s-%s-%06d',
            strtoupper((string) ($program?->code ?? 'DKP')),
            $printedAtWita->format('Y'),
            ($courseGrade->id * 137) + ($courseGrade->user_id * 17)
        );
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6">
        {{-- Screen-Only Floating Print Control Bar --}}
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
                    <span class="w-2 h-2 rounded-full bg-[#395F95]"></span>
                    <span>Pratinjau Cetak Lembar Penilaian Resmi Ditjen Hubla / STCW A4 (WITA)</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded bg-[#EFF4FF] text-[11px] font-mono font-semibold text-[#44474E]">
                    ISO 216 A4 (210 &times; 297 mm)
                </span>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0B2545] hover:bg-[#001026] text-white text-xs font-bold shadow-sm transition-colors cursor-pointer"
                >
                    <span>Cetak / Simpan PDF (Ctrl+P)</span>
                </button>
            </div>
        </div>

        {{-- A4 Sheet Container --}}
        <article class="max-w-[860px] mx-auto bg-white text-[#0B1C30] p-6 sm:p-10 md:p-12 shadow-xl rounded-xl border border-[#DCE9FF] print:border-0 print:shadow-none print:p-0 relative overflow-hidden">
            {{-- Kop Surat Kedinasan --}}
            <header class="relative flex flex-col mb-5">
                <div class="flex items-center justify-between gap-4 pb-3">
                    <div class="w-24 shrink-0 flex items-center justify-start">
                        <img src="{{ asset('images/logo2-light.png') }}" alt="LENTERA Poltekpel Barombong" class="h-14 w-auto object-contain">
                    </div>
                    <div class="flex-1 text-center px-2">
                        <div class="font-display text-xs font-bold tracking-wider uppercase text-[#0B1C30]">Kementerian Perhubungan</div>
                        <div class="font-display text-sm font-extrabold tracking-wide uppercase text-[#0B1C30]">Direktorat Jenderal Perhubungan Laut</div>
                        <div class="text-[11px] font-bold uppercase text-[#44474E]">Badan Pengembangan Sumber Daya Manusia Perhubungan</div>
                        <h2 class="font-display text-base sm:text-lg font-extrabold text-[#0B2545] tracking-wider uppercase mt-0.5">
                            Politeknik Pelayaran Barombong
                        </h2>
                        <p class="text-[10px] text-[#44474E] leading-tight mt-1">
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
            <section class="text-center mb-6">
                <h1 class="font-display text-base sm:text-lg font-black uppercase tracking-wider text-[#0B2545]">
                    Berita Acara &amp; Lembar Penilaian Kompetensi Diklat
                </h1>
                <p class="text-xs font-bold uppercase text-[#395F95] tracking-wide mt-1">
                    {{ $program?->name ?? 'Diklat Keterampilan Pelaut (DKP)' }} ({{ $program?->code ?? 'DKP' }})
                </p>
                <div class="inline-block mt-1.5 px-3 py-0.5 bg-[#DCE9FF]/60 rounded text-[10px] font-semibold text-[#0B1C30]">
                    Acuan Standar: {{ $program?->stcw_reference ?? 'STCW 1978' }} &bull; IMO Model Course {{ $program?->imo_model_course ?? '-' }}
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-4 px-3.5 py-2.5 bg-[#EFF4FF] rounded-lg text-left text-[11px] tabular-nums">
                    <div class="flex items-center gap-2">
                        <span class="text-[#44474E] font-semibold">Nomor Berita Acara:</span>
                        <span class="font-mono font-bold text-[#001026]">{{ $docNumber }}</span>
                    </div>
                    <div class="flex items-center sm:justify-end gap-2">
                        <span class="text-[#44474E] font-semibold">Tanggal Penetapan:</span>
                        <span class="font-bold">{{ $printedAtWita->translatedFormat('d F Y, H:i') }} WITA</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[#44474E] font-semibold">Mata Pelajaran:</span>
                        <span class="font-bold text-[#001026]">[{{ $course?->code }}] {{ $course?->title }}</span>
                    </div>
                    <div class="flex items-center sm:justify-end gap-2">
                        <span class="text-[#44474E] font-semibold">Angkatan:</span>
                        <span class="font-semibold">{{ $cohort?->name ?? '-' }}</span>
                    </div>
                </div>
            </section>

            {{-- I. Identitas Taruna --}}
            <section class="mb-5">
                <div class="text-[11px] uppercase tracking-wider font-extrabold text-[#001026] mb-1.5 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0B2545]"></span>
                    <span>I. Identitas Peserta Uji / Taruna</span>
                </div>
                <div class="rounded-lg bg-[#EFF4FF] border border-[#DCE9FF] p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11.5px]">
                    <div class="space-y-1.5">
                        <div class="flex justify-between gap-2">
                            <span class="text-[#44474E]">Nama Lengkap Taruna:</span>
                            <span class="font-bold text-[#001026] text-right">{{ $taruna?->name ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#44474E]">Nomor Induk / NIT:</span>
                            <span class="font-mono font-bold tabular-nums">{{ $taruna?->identity_number ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#44474E]">Unit / Pangkat / Jurusan:</span>
                            <span class="font-semibold text-right">{{ $taruna?->rank_or_unit ?: 'Taruna Diklat DKP' }}</span>
                        </div>
                    </div>
                    <div class="space-y-1.5 sm:border-l sm:border-[#C4C6CF]/40 sm:pl-3.5">
                        <div class="flex justify-between gap-2">
                            <span class="text-[#44474E]">Surel Terdaftar:</span>
                            <span class="font-medium text-right">{{ $taruna?->email ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#44474E]">Jam Pelajaran (JP):</span>
                            <span class="font-mono font-bold tabular-nums">{{ $course?->jp ?? 0 }} JP</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#44474E]">Batas Kelulusan (KKM):</span>
                            <span class="font-mono font-bold text-[#BA1A1A] tabular-nums">{{ number_format($passingGrade, 2) }} / 100.00</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- II. Rubrik Rekapitulasi Nilai Komponen --}}
            <section class="mb-5">
                <div class="text-[11px] uppercase tracking-wider font-extrabold text-[#001026] mb-1.5 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0B2545]"></span>
                        <span>II. Matriks Penilaian Kompetensi STCW</span>
                    </div>
                    <span class="text-[10px] text-[#44474E] font-normal">Pembobotan Kurikulum Resmi LENTERA</span>
                </div>
                <div class="overflow-x-auto rounded-lg border border-[#DCE9FF]">
                    <table class="w-full text-left text-[11px] tabular-nums border-collapse">
                        <thead>
                            <tr class="bg-[#0B2545] text-white text-[10.5px] uppercase tracking-wide">
                                <th class="py-2.5 px-3 text-center w-10">No</th>
                                <th class="py-2.5 px-3">Komponen Penilaian</th>
                                <th class="py-2.5 px-3 text-center w-20">Bobot</th>
                                <th class="py-2.5 px-3 text-center w-24">Skor Mentah</th>
                                <th class="py-2.5 px-3 text-center w-24">Kontribusi</th>
                                <th class="py-2.5 px-3 text-center w-28">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5EEFF]">
                            <tr class="bg-white">
                                <td class="py-2.5 px-3 text-center font-bold text-[#44474E]">1</td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-[#001026]">Evaluasi Teori &amp; Kuis CBT STCW</div>
                                    <div class="text-[10px] text-[#44474E]">Rata-rata seluruh kuis sub-topik wajib mata pelajaran</div>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono">{{ $wTeori }}%</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ number_format($teoriScore, 2) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-[#395F95]">{{ number_format($weightedTeori, 2) }}</td>
                                <td class="py-2.5 px-3 text-center text-[10px] font-semibold">
                                    {{ $teoriScore >= $passingGrade ? 'Memenuhi' : 'Pembinaan' }}
                                </td>
                            </tr>
                            <tr class="bg-[#EFF4FF]/50">
                                <td class="py-2.5 px-3 text-center font-bold text-[#44474E]">2</td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-[#001026]">Asesmen Praktik Mandiri &amp; Simulator</div>
                                    <div class="text-[10px] text-[#44474E]">Penilaian observasi laporan &amp; unjuk kerja laboratorium</div>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono">{{ $wPraktik }}%</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ number_format($praktikScore, 2) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-[#395F95]">{{ number_format($weightedPraktik, 2) }}</td>
                                <td class="py-2.5 px-3 text-center text-[10px] font-semibold">
                                    {{ $praktikScore >= $passingGrade ? 'Memenuhi' : 'Pembinaan' }}
                                </td>
                            </tr>
                            <tr class="bg-white">
                                <td class="py-2.5 px-3 text-center font-bold text-[#44474E]">3</td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-[#001026]">Ujian Akhir Mata Pelajaran</div>
                                    <div class="text-[10px] text-[#44474E]">Kombinasi Pilihan Ganda, Esai Reflektif &amp; Praktik Akhir</div>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono">{{ $wUjian }}%</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold">{{ number_format($ujianScore, 2) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-[#395F95]">{{ number_format($weightedUjian, 2) }}</td>
                                <td class="py-2.5 px-3 text-center text-[10px] font-semibold">
                                    {{ $ujianScore >= $passingGrade ? 'Memenuhi' : 'Pembinaan' }}
                                </td>
                            </tr>
                            <tr class="bg-[#0B2545] text-white font-bold">
                                <td colspan="2" class="py-3 px-3 text-right uppercase tracking-wider text-xs">
                                    Total Skor Kumulatif Akhir (Skala 100.00):
                                </td>
                                <td class="py-3 px-3 text-center font-mono">100%</td>
                                <td class="py-3 px-3 text-center font-mono">&mdash;</td>
                                <td class="py-3 px-3 text-center font-mono text-base font-black bg-[#001026]">
                                    {{ number_format($finalScore, 2) }}
                                </td>
                                <td class="py-3 px-3 text-center text-[10px] uppercase bg-[#395F95]">
                                    {{ $courseGrade->is_passed ? 'LULUS' : 'BELUM LULUS' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- III. Keputusan Yudisium & Catatan Asesor --}}
            <section class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-6">
                <div class="p-3.5 bg-[#EFF4FF] border border-[#DCE9FF] rounded-lg flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-[#44474E] font-bold">Hasil Evaluasi Yudisium:</span>
                        <div class="mt-2">
                            <p class="font-display text-sm font-black tracking-wide {{ $courseGrade->is_passed ? 'text-emerald-700' : 'text-[#BA1A1A]' }}">
                                {{ $courseGrade->is_passed ? 'KOMPETEN (LULUS)' : 'BELUM KOMPETEN' }}
                            </p>
                            <p class="text-[10px] text-[#44474E] mt-0.5">
                                KKM Mata Pelajaran: {{ number_format($passingGrade, 2) }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-t border-[#DCE9FF] text-center">
                        <span class="text-[9px] text-[#44474E] uppercase">Predikat Kelulusan:</span>
                        <p class="text-xs font-extrabold text-[#395F95]">{{ $gradeLetter }}</p>
                    </div>
                </div>

                <div class="md:col-span-2 p-3.5 bg-[#EFF4FF] border border-[#DCE9FF] rounded-lg flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-[#44474E] font-bold">Rekaman Asesor &amp; Catatan Praktik:</span>
                        @if ($practiceSubmissions->isNotEmpty())
                            <ul class="mt-2 space-y-1 text-[11px] text-[#0B1C30]">
                                @foreach ($practiceSubmissions as $ps)
                                    <li>
                                        <strong>{{ $ps->subTopic?->title ?? 'Praktik' }}</strong>
                                        (Skor: {{ $ps->score !== null ? number_format((float) $ps->score, 2) : 'Menunggu' }}):
                                        <span class="italic text-[#44474E]">
                                            {{ $ps->evaluation_notes ?: 'Laporan praktik terunggah dan tercatat pada sistem LENTERA.' }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-[11px] text-[#44474E] italic">
                                Rekapitulasi nilai otomatis terhitung berdasarkan seluruh komponen evaluasi yang tercatat pada sistem LENTERA Poltekpel Barombong.
                            </p>
                        @endif
                    </div>
                    <div class="mt-2 text-right text-[9px] text-[#44474E]">
                        Dicatat secara digital pada Sistem LENTERA Poltekpel Barombong (Asia/Makassar)
                    </div>
                </div>
            </section>

            {{-- IV. Pengesahan Tripartite --}}
            <section class="pt-4 border-t border-[#DCE9FF]">
                <div class="text-right text-[11px] text-[#44474E] mb-4">
                    Ditetapkan di <span class="font-semibold text-[#0B1C30]">Makassar (Barombong)</span> pada tanggal
                    <span class="font-semibold text-[#0B1C30]">{{ $printedAtWita->translatedFormat('d F Y') }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                    <div class="flex flex-col items-center justify-between min-h-[135px] p-3 rounded-lg border border-[#E5EEFF]">
                        <div class="text-[11px] text-[#44474E]">Peserta Teruji (Taruna),</div>
                        <div class="text-[10px] font-mono text-[#395F95] italic">Tertanda Elektronik</div>
                        <div>
                            <p class="text-[11px] font-bold text-[#001026] underline uppercase">{{ $taruna?->name ?? '-' }}</p>
                            <p class="text-[10px] font-mono text-[#44474E]">NIT. {{ $taruna?->identity_number ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col items-center justify-between min-h-[135px] p-3 rounded-lg border border-[#E5EEFF]">
                        <div class="text-[11px] text-[#44474E]">Dosen Pengampu / Asesor,</div>
                        <div class="px-2.5 py-1 rounded-full border border-dashed border-[#395F95]/50 text-[8px] font-bold uppercase text-[#395F95]">
                            Terverifikasi LENTERA
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-[#001026] underline">{{ $assessor?->name ?? 'Dosen Pengampu DKP' }}</p>
                            <p class="text-[10px] font-mono text-[#44474E]">NIP/NIDN. {{ $assessor?->identity_number ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col items-center justify-between min-h-[135px] p-3 rounded-lg border border-[#E5EEFF]">
                        <div class="text-[11px] text-[#44474E]">Mengetahui,<br><strong class="text-[#0B1C30]">Bagian Akademik DKP</strong></div>
                        <div class="text-[10px] font-mono text-[#395F95]">Poltekpel Barombong</div>
                        <div>
                            <p class="text-[11px] font-bold text-[#001026] underline">Koordinator Program DKP</p>
                            <p class="text-[10px] text-[#44474E]">BPSDM Perhubungan</p>
                        </div>
                    </div>
                </div>

                {{-- Footer QR Verification Strip --}}
                <div class="mt-6 bg-[#EFF4FF] border border-[#DCE9FF] rounded-lg p-3 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-white p-1 rounded border border-[#DCE9FF] shrink-0 flex items-center justify-center">
                            <svg class="w-full h-full text-[#001026]" fill="currentColor" viewBox="0 0 44 44">
                                <path d="M0 0h14v14H0V0zm2 2v10h10V2H2zm2 2h6v6H4V4zm26-4h14v14H30V0zm2 2v10h10V2H32zm2 2h6v6H34V4zM0 30h14v14H0V30zm2 2v10h10V32H2zm2 2h6v6H4v-6zm18-32h4v4h-4V2zm6 0h2v4h-2V2zm-4 6h2v4h-2V8zm4 0h4v2h-4V8zm-8 4h2v2h-2v-2zm12 0h2v4h-2v-4zm-8 4h4v2h-4v-2zm-6 2h2v4h-2v-4zm10 2h4v2h-4v-2zm-4 2h2v2h-2v-2zm12 0h4v4h-4v-4zm-8 2h2v4h-2v-4zm-6 2h2v2h-2v-2zm14 2h2v4h-2v-4zm-14 2h4v2h-4v-2zm8 0h2v4h-2v-4zm-8 4h2v2h-2v-2zm4 0h2v2h-2v-2zm6 0h4v2h-4v-2z" />
                            </svg>
                        </div>
                        <div class="text-[10px]">
                            <div class="font-bold text-[#001026]">Otentikasi Dokumen Elektronik Terintegrasi LENTERA</div>
                            <div class="font-mono text-[#44474E]">ID Validasi: <strong>{{ $validationCode }}</strong></div>
                            <div class="text-[9px] text-[#74777F]">Dokumen resmi sistem informasi akademik Non-Revalidasi Poltekpel Barombong.</div>
                        </div>
                    </div>
                    <span class="shrink-0 px-3 py-1 rounded-lg bg-[#DCE9FF] text-[#001026] text-[10px] font-bold uppercase">
                        Sah Secara Sistem
                    </span>
                </div>
            </section>
        </article>
    </div>
</body>
</html>
