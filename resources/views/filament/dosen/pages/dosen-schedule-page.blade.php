<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#E5EEFF] text-[#001026] dark:bg-[#FFC665]/15 dark:text-[#FFC665] mb-2">
                    Penugasan Instruktur &amp; Simulator
                </div>
                <h3 class="font-display text-lg font-bold text-[#001026] dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#395F95] dark:text-[#FFC665] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Kalender Mengajar &amp; Praktik Maritim (Zona Waktu WITA)</span>
                </h3>
                <p class="text-sm text-[#44474E] dark:text-[#94B8E8] mt-1">
                    Daftar seluruh sesi teori kelas, pelatihan simulator, dan praktik lapangan yang ditugaskan kepada Anda di Poltekpel Barombong.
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
                        <th class="px-4 py-3.5">Waktu Mulai - Selesai (WITA)</th>
                        <th class="px-4 py-3.5">Program &amp; Angkatan</th>
                        <th class="px-4 py-3.5">Mata Pelajaran &amp; Modul</th>
                        <th class="px-4 py-3.5">Jenis Sesi</th>
                        <th class="px-4 py-3.5">Lokasi / Fasilitas</th>
                        <th class="px-4 py-3.5 text-center">Status Akses Taruna</th>
                        @if (\App\Models\SystemSetting::isFeatureEnabled('absensi_sesi_diklat'))
                            <th class="px-4 py-3.5 text-center">Presensi Taruna</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5EEFF] dark:divide-[#1E3555]/50 text-[#0B1C30] dark:text-[#D6E3FC]">
                    @forelse ($this->schedules as $schedule)
                        @php
                            $tarunasCount = $schedule->cohort?->tarunas?->count() ?? 0;
                            $attendancesCount = $schedule->attendances->count();
                            $presentCount = $schedule->attendances->where('status', \App\Enums\AttendanceStatus::Hadir)->count();
                        @endphp
                        <tr class="hover:bg-[#EFF4FF]/60 dark:hover:bg-[#0E223D] transition-colors">
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                <div class="font-bold text-[#001026] dark:text-white">
                                    {{ \Carbon\CarbonImmutable::parse($schedule->start_time)->setTimezone('Asia/Makassar')->format('d M Y') }}
                                </div>
                                <div class="text-[#44474E] dark:text-[#94B8E8]">
                                    {{ \Carbon\CarbonImmutable::parse($schedule->start_time)->setTimezone('Asia/Makassar')->format('H:i') }} -
                                    {{ \Carbon\CarbonImmutable::parse($schedule->end_time)->setTimezone('Asia/Makassar')->format('H:i') }} WITA
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#FFC665] mb-1">
                                    {{ $schedule->cohort?->trainingProgram?->code ?? '-' }}
                                </span>
                                <div class="font-medium text-xs">{{ $schedule->cohort?->name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold text-[#001026] dark:text-white">
                                    {{ $schedule->course?->title ?? '-' }}
                                </div>
                                <div class="text-[#44474E] dark:text-[#94B8E8] mt-0.5">
                                    {{ $schedule->subTopic?->title ?? 'Sesi Pelatihan Umum' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#A5C9FA]">
                                    {{ $schedule->session_type?->getLabel() ?? 'Teori' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium text-[#395F95] dark:text-[#A5C9FA]">
                                    {{ $schedule->facility?->name ?? 'Ruang Kelas Umum' }}
                                </div>
                                <div class="text-[#44474E] dark:text-[#94B8E8] text-xs font-mono">
                                    {{ $schedule->facility?->code }} - {{ $schedule->facility?->location }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($schedule->is_override_unlocked)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/20 dark:text-[#FFC665] dark:border-[#FFC665]/30">
                                        Override Terbuka
                                    </span>
                                @elseif ($schedule->unlock_at !== null && \Carbon\CarbonImmutable::now('Asia/Makassar')->gte($schedule->unlock_at))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-400 dark:border-emerald-500/30">
                                        Terbuka
                                    </span>
                                @elseif ($schedule->unlock_at !== null)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#EFF4FF] text-[#44474E] border border-[#C4C6CF]/60 dark:bg-[#132032] dark:text-[#94B8E8] dark:border-[#1E3555]">
                                        Terkunci s/d {{ \Carbon\CarbonImmutable::parse($schedule->unlock_at)->setTimezone('Asia/Makassar')->format('d/m H:i') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#EFF4FF] text-[#44474E] border border-[#C4C6CF]/60 dark:bg-[#132032] dark:text-[#94B8E8] dark:border-[#1E3555]">
                                        Belum Dijadwalkan
                                    </span>
                                @endif
                            </td>
                            @if (\App\Models\SystemSetting::isFeatureEnabled('absensi_sesi_diklat'))
                                <td class="px-4 py-3 text-center">
                                    <div class="space-y-1">
                                        <button
                                            type="button"
                                            wire:click="openAttendanceModal({{ $schedule->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-[#0B2545] hover:bg-[#134074] text-white dark:bg-[#FFC665] dark:hover:bg-[#e0b020] dark:text-slate-900 transition-colors cursor-pointer"
                                        >
                                            <x-heroicon-m-clipboard-document-check class="w-4 h-4 inline-block" />
                                            <span>{{ $attendancesCount > 0 ? 'Edit Presensi' : 'Catat Presensi' }}</span>
                                        </button>
                                        @if ($attendancesCount > 0)
                                            <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums">
                                                Tercatat: {{ $presentCount }}/{{ $tarunasCount }} Hadir
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ \App\Models\SystemSetting::isFeatureEnabled('absensi_sesi_diklat') ? 7 : 6 }}" class="px-4 py-8 text-center text-[#44474E] dark:text-[#94B8E8]">
                                Belum ada penugasan jadwal mengajar untuk akun Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Attendance Recording Modal --}}
        @if ($this->selectedSchedule !== null)
            @php $selSchedule = $this->selectedSchedule; @endphp
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div class="relative w-full max-w-3xl bg-white dark:bg-[#0B1A2E] rounded-2xl border border-[#DCE9FF] dark:border-[#1E3555] shadow-2xl overflow-hidden my-8">
                    <div class="px-6 py-4 bg-[#EFF4FF] dark:bg-[#071426] border-b border-[#DCE9FF] dark:border-[#1E3555] flex items-center justify-between">
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-primary-700 text-white dark:bg-[#FFC665] dark:text-slate-900 mb-1">
                                Presensi Sesi Diklat
                            </span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">
                                {{ $selSchedule->course?->title }} &bull; {{ $selSchedule->subTopic?->title ?? 'Sesi Umum' }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Angkatan: {{ $selSchedule->cohort?->name }} | {{ \Carbon\CarbonImmutable::parse($selSchedule->start_time)->setTimezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeAttendanceModal"
                            class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-2"
                        >
                            <x-heroicon-m-x-mark class="w-6 h-6" />
                        </button>
                    </div>

                    <form wire:submit.prevent="saveAttendance" class="p-6 space-y-4 max-h-[60vh] overflow-y-auto">
                        @if ($selSchedule->cohort?->tarunas->isEmpty())
                            <div class="text-center py-6 text-sm text-slate-500">
                                Belum ada taruna yang terdaftar pada angkatan ini.
                            </div>
                        @else
                            <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                                <thead class="bg-slate-50 dark:bg-slate-900/50 uppercase font-semibold text-slate-600 dark:text-slate-400">
                                    <tr>
                                        <th class="px-3 py-2.5">No &amp; Nama Taruna</th>
                                        <th class="px-3 py-2.5">Status Presensi</th>
                                        <th class="px-3 py-2.5">Keterangan / Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($selSchedule->cohort->tarunas as $idx => $taruna)
                                        <tr>
                                            <td class="px-3 py-3">
                                                <div class="font-bold text-slate-900 dark:text-white">
                                                    {{ $idx + 1 }}. {{ $taruna->name }}
                                                </div>
                                                <div class="text-[11px] font-mono text-slate-500">
                                                    NIT: {{ $taruna->identity_number ?: '-' }}
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 whitespace-nowrap">
                                                <div class="flex items-center gap-2">
                                                    @foreach (\App\Enums\AttendanceStatus::cases() as $st)
                                                        <label class="inline-flex items-center gap-1 cursor-pointer">
                                                            <input
                                                                type="radio"
                                                                wire:model="attendanceData.{{ $taruna->id }}.status"
                                                                value="{{ $st->value }}"
                                                                class="text-primary-600 focus:ring-primary-500 text-xs"
                                                            />
                                                            <span class="text-xs font-medium">{{ $st->getLabel() }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <input
                                                    type="text"
                                                    wire:model="attendanceData.{{ $taruna->id }}.notes"
                                                    placeholder="Catatan (opsional)"
                                                    class="w-full px-2 py-1 text-xs rounded border border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-white focus:ring-primary-500"
                                                />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif

                        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3">
                            <button
                                type="button"
                                wire:click="closeAttendanceModal"
                                class="px-4 py-2 rounded-lg text-xs font-bold border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="px-5 py-2 rounded-lg text-xs font-bold text-white bg-primary-700 hover:bg-primary-800 dark:bg-[#FFC665] dark:text-slate-900 transition-colors shadow-sm"
                            >
                                Simpan Presensi Sesi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
