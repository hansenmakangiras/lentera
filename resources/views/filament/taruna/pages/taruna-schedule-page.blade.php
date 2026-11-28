<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#E5EEFF] text-[#001026] dark:bg-[#FFC665]/15 dark:text-[#FFC665] mb-2">
                    Kalender Akademik Resmi
                </div>
                <h3 class="font-display text-lg font-bold text-[#001026] dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#395F95] dark:text-[#FFC665] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Jadwal Diklat Keterampilan Pelaut (Zona Waktu WITA)</span>
                </h3>
                <p class="text-sm text-[#44474E] dark:text-[#94B8E8] mt-1">
                    Jadwal resmi pembelajaran kelas teori, latihan simulator, dan praktik lapangan Anda di Kampus Politeknik Pelayaran Barombong.
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] text-xs font-mono font-bold text-[#001026] dark:text-[#FFC665] shrink-0">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Asia/Makassar (UTC+8)</span>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] shadow-sm">
            <table class="w-full text-left text-sm divide-y divide-[#DCE9FF] dark:divide-[#1E3555] tabular-nums">
                <thead class="bg-[#EFF4FF] dark:bg-[#030C18] text-[11px] font-bold uppercase tracking-wider text-[#001026] dark:text-[#94B8E8]">
                    <tr>
                        <th class="px-4 py-3.5">Hari &amp; Tanggal (WITA)</th>
                        <th class="px-4 py-3.5">Waktu Sesi</th>
                        <th class="px-4 py-3.5">Mata Pelajaran &amp; Silabus</th>
                        <th class="px-4 py-3.5">Jenis Sesi</th>
                        <th class="px-4 py-3.5">Fasilitas / Lab</th>
                        <th class="px-4 py-3.5">Dosen Pengampu</th>
                        <th class="px-4 py-3.5 text-center">Status Pembukaan</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5EEFF] dark:divide-[#1E3555]/50 text-[#0B1C30] dark:text-[#D6E3FC]">
                    @forelse ($this->schedules as $schedule)
                        <tr class="hover:bg-[#EFF4FF]/60 dark:hover:bg-[#0E223D] transition-colors">
                            <td class="px-4 py-3 font-semibold text-xs whitespace-nowrap">
                                {{ \Carbon\CarbonImmutable::parse($schedule->waktu_mulai)->setTimezone('Asia/Makassar')->translatedFormat('l, d F Y') }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap text-[#44474E] dark:text-[#94B8E8]">
                                {{ \Carbon\CarbonImmutable::parse($schedule->waktu_mulai)->setTimezone('Asia/Makassar')->format('H:i') }} -
                                {{ \Carbon\CarbonImmutable::parse($schedule->waktu_selesai)->setTimezone('Asia/Makassar')->format('H:i') }} WITA
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-bold text-[#001026] dark:text-white">
                                    {{ $schedule->course?->title ?? '-' }}
                                </div>
                                <div class="text-[#44474E] dark:text-[#94B8E8] mt-0.5">
                                    {{ $schedule->subTopic?->title ?? 'Sesi Pembelajaran' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#A5C9FA]">
                                    {{ $schedule->session_type?->getLabel() ?? 'Teori' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold">{{ $schedule->facility?->name ?? 'Ruang Kelas' }}</div>
                                <div class="text-[#44474E] dark:text-[#94B8E8] font-mono text-[11px]">{{ $schedule->facility?->location }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium">
                                {{ $schedule->dosen?->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($schedule->is_override_unlocked || ($schedule->unlock_at !== null && \Carbon\CarbonImmutable::now('Asia/Makassar')->gte($schedule->unlock_at)))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30">
                                        Modul Terbuka
                                    </span>
                                @elseif ($schedule->unlock_at !== null)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#EFF4FF] text-[#44474E] border border-[#C4C6CF]/60 dark:bg-[#132032] dark:text-[#94B8E8] dark:border-[#1E3555]">
                                        Terkunci s/d {{ \Carbon\CarbonImmutable::parse($schedule->unlock_at)->setTimezone('Asia/Makassar')->format('d M H:i') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#EFF4FF] text-[#44474E] border border-[#C4C6CF]/60 dark:bg-[#132032] dark:text-[#94B8E8] dark:border-[#1E3555]">
                                        Belum Dijadwalkan
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if ($schedule->cohort_id && $schedule->course_id)
                                    <a
                                        href="{{ \App\Filament\Taruna\Pages\CourseLearningPage::getUrl(['selectedCohortId' => $schedule->cohort_id, 'selectedCourseId' => $schedule->course_id], panel: 'taruna') }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-[#134074] hover:bg-[#1e528f] text-white dark:bg-[#FFC665] dark:text-[#001026] dark:hover:bg-[#FFC665]/90 transition-colors shadow-xs"
                                    >
                                        <span>Buka Modul</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                    </a>
                                @else
                                    <span class="text-xs text-[#94a3b8]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-[#44474E] dark:text-[#94B8E8]">
                                Belum ada jadwal yang terdaftar untuk angkatan Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
