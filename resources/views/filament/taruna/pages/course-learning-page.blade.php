<x-filament-panels::page>
    @php
        $cohort = $this->cohort;
        $course = $this->course;
        $taruna = auth()->user();
        $statuses = $this->subTopicStatuses;
        $totalModules = $statuses->count();
        $passedModules = $statuses->filter(fn (array $item): bool => (bool) ($item['is_passed'] ?? false))->count();
        $progressPct = $totalModules > 0 ? (int) round(($passedModules / $totalModules) * 100) : 0;
        $remainingModules = max(0, $totalModules - $passedModules);
        $leadInstructor = $course?->lecturers?->first();
    @endphp

    <div class="space-y-6">
        @if (! $cohort || ! $course)
            <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/90 dark:bg-[#0B1A2E] p-8 text-center shadow-sm">
                <div class="mx-auto w-12 h-12 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-[#FFC665] flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" />
                    </svg>
                </div>
                <h3 class="font-display text-lg font-bold text-amber-900 dark:text-white">
                    Anda Belum Terdaftar Pada Angkatan Diklat Aktif
                </h3>
                <p class="text-sm text-amber-800 dark:text-[#94B8E8] mt-2 max-w-xl mx-auto">
                    Silakan hubungi Bagian Administrasi Akademik Poltekpel Barombong untuk pendaftaran dan penugasan angkatan diklat DKP.
                </p>
            </div>
        @else
            {{-- Screen 3: Course Header Bar & Metadata Matrix --}}
            <section class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-5 sm:p-6 shadow-sm space-y-5">
                {{-- Top Breadcrumb & Accreditation / WITA Ribbon --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#44474E] dark:text-[#94B8E8]">
                        <span class="font-semibold text-[#001026] dark:text-white">Panel Taruna</span>
                        <span class="text-[#C4C6CF] dark:text-[#1E3555]">/</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-[#E5EEFF] dark:bg-[#132032] text-[#001026] dark:text-[#D6E3FC] font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#395F95] dark:bg-[#FFC665]"></span>
                            <span>{{ $cohort->trainingProgram?->code ?? 'DKP' }} &bull; {{ $cohort->name }}</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D5E3FF] text-[#001C3B] dark:bg-[#132032] dark:text-[#94B8E8] text-[11px] font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Akreditasi DJPL Kemenhub RI</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] text-[#44474E] dark:text-[#94B8E8] text-[11px] font-semibold tabular-nums">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Waktu Server: <strong class="text-[#001026] dark:text-white">WITA (UTC+8)</strong></span>
                        </span>
                    </div>
                </div>

                {{-- Course Title & Cohort/Course Selectors --}}
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665]">
                            Mata Pelajaran Wajib STCW &bull; Kode {{ $course->code }}
                        </span>
                        <h2 class="font-display text-xl sm:text-2xl font-extrabold text-[#001026] dark:text-white tracking-tight mt-0.5">
                            {{ $course->title }}
                        </h2>
                        @if (\App\Models\SystemSetting::isFeatureEnabled('pemetaan_kompetensi_stcw_imo'))
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-[#DCE9FF] dark:bg-[#1E3555] text-[#001026] dark:text-[#D5E3FF] text-[10px] font-bold tracking-wide">
                                    <x-heroicon-m-shield-check class="w-3.5 h-3.5 text-primary-600 dark:text-[#FFC665]" />
                                    Standar Kompetensi: {{ $course->stcw_competence_code ?: 'STCW A-VI/1 (Resolusi MSC.560(108))' }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-amber-500/10 border border-amber-500/20 text-amber-800 dark:text-amber-300 text-[10px] font-bold">
                                    <x-heroicon-m-academic-cap class="w-3.5 h-3.5 text-amber-500" />
                                    IMO Model Course: {{ $course->imo_model_course_ref ?: 'IMO Model Course 1.19' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if ($this->availableCohorts->count() > 1)
                            <div class="flex items-center gap-2">
                                <label for="selector-cohort" class="text-xs font-semibold text-[#44474E] dark:text-[#94B8E8]">Angkatan:</label>
                                <select
                                    id="selector-cohort"
                                    wire:model.live="selectedCohortId"
                                    class="rounded-lg border border-[#C4C6CF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#071426] text-[#0B1C30] dark:text-[#D6E3FC] text-xs font-semibold px-3 py-1.5 focus:ring-[#395F95]"
                                >
                                    @foreach ($this->availableCohorts as $availableCohort)
                                        <option value="{{ $availableCohort->id }}">
                                            [{{ $availableCohort->trainingProgram?->code }}] {{ $availableCohort->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if ($this->availableCourses->count() > 1)
                            <div class="flex items-center gap-2">
                                <label for="selector-course" class="text-xs font-semibold text-[#44474E] dark:text-[#94B8E8]">Mata Pelajaran:</label>
                                <select
                                    id="selector-course"
                                    wire:model.live="selectedCourseId"
                                    class="rounded-lg border border-[#C4C6CF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#071426] text-[#0B1C30] dark:text-[#D6E3FC] text-xs font-semibold px-3 py-1.5 focus:ring-[#395F95]"
                                >
                                    @foreach ($this->availableCourses as $c)
                                        <option value="{{ $c->id }}">[{{ $c->code }}] {{ $c->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <a
                            href="{{ route('report.logbook.print', $cohort) }}"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#E5EEFF] hover:bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:hover:bg-[#0E223D] dark:text-[#D6E3FC] dark:border dark:border-[#1E3555] text-xs font-bold transition-colors"
                        >
                            <svg class="w-4 h-4 text-[#395F95] dark:text-[#FFC665]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span>Cetak Logbook A4</span>
                        </a>
                    </div>
                </div>

                {{-- 4-Column Metadata Matrix --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="p-3 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555]">
                        <span class="block text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Regulasi Internasional</span>
                        <span class="block text-xs sm:text-sm font-bold text-[#001026] dark:text-white truncate mt-0.5">
                            {{ $cohort->trainingProgram?->stcw_reference ?: 'STCW 1978 Amandemen' }}
                        </span>
                    </div>
                    <div class="p-3 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555]">
                        <span class="block text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Standar Kurikulum</span>
                        <span class="block text-xs sm:text-sm font-bold text-[#001026] dark:text-white truncate mt-0.5">
                            IMO Model Course {{ $cohort->trainingProgram?->imo_model_course ?: '-' }}
                        </span>
                    </div>
                    <div class="p-3 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555]">
                        <span class="block text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Instruktur Penanggung Jawab</span>
                        <span class="block text-xs sm:text-sm font-bold text-[#001026] dark:text-white truncate mt-0.5">
                            {{ $leadInstructor?->name ?: 'Tim Dosen Poltekpel Barombong' }}
                        </span>
                    </div>
                    <div class="p-3 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555] tabular-nums">
                        <span class="block text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">Target Kelulusan &amp; Beban</span>
                        <span class="block text-xs sm:text-sm font-bold text-[#395F95] dark:text-[#FFC665] truncate mt-0.5">
                            KKM {{ number_format((float) ($course->passing_grade ?? 70), 2) }} &bull; {{ $course->jp ?? 0 }} JP
                        </span>
                    </div>
                </div>

                {{-- Curriculum Progress Bar --}}
                <div class="pt-1 space-y-1.5 tabular-nums">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-[#44474E] dark:text-[#94B8E8] font-medium">
                            Kemajuan Kurikulum:
                            <strong class="text-[#001026] dark:text-white font-mono">
                                {{ $progressPct }}% ({{ $passedModules }} dari {{ $totalModules }} Modul Selesai)
                            </strong>
                        </span>
                        <span class="font-bold text-[#395F95] dark:text-[#FFC665]">
                            @if ($totalModules > 0 && $remainingModules === 0)
                                Seluruh Sub-Topik Lulus &bull; Siap Evaluasi Akhir
                            @else
                                {{ $remainingModules }} Modul Tersisa Menuju Evaluasi
                            @endif
                        </span>
                    </div>
                    <div class="w-full h-2.5 bg-[#E5EEFF] dark:bg-[#030C18] rounded-full overflow-hidden">
                        <div
                            class="h-full bg-gradient-to-r from-[#0B2545] via-[#395F95] to-[#C59B27] dark:from-[#395F95] dark:to-[#FFC665] transition-all duration-500 rounded-full"
                            style="width: {{ $progressPct }}%;"
                        ></div>
                    </div>
                </div>
            </section>

            {{-- Feature Toggle: Cohort Announcements Banner --}}
            @if (\App\Models\SystemSetting::isFeatureEnabled('pengumuman_angkatan'))
                @php
                    $courseAnnouncements = \App\Models\CohortAnnouncement::query()
                        ->where('cohort_id', $cohort->id)
                        ->active()
                        ->orderByRaw("CASE priority WHEN 'mendesak' THEN 1 WHEN 'penting' THEN 2 ELSE 3 END")
                        ->get();
                @endphp
                @if ($courseAnnouncements->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($courseAnnouncements as $announcement)
                            @php
                                $isUrgent = $announcement->priority->value === 'mendesak';
                                $isImportant = $announcement->priority->value === 'penting';
                                $annBg = $isUrgent
                                    ? 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-900/50 dark:text-rose-200'
                                    : ($isImportant
                                        ? 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/40 dark:border-amber-900/50 dark:text-amber-200'
                                        : 'bg-[#EFF4FF] border-[#DCE9FF] text-[#001026] dark:bg-[#071426] dark:border-[#1E3555] dark:text-[#D6E3FC]');
                                $badgeStyle = $isUrgent
                                    ? 'bg-rose-600 text-white'
                                    : ($isImportant ? 'bg-amber-500 text-slate-900 font-bold' : 'bg-[#0B2545] text-white dark:bg-[#FFC665] dark:text-[#432C00]');
                            @endphp
                            <div class="rounded-xl border p-4 shadow-sm {{ $annBg }} flex items-start gap-3.5">
                                <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider shrink-0 mt-0.5 {{ $badgeStyle }}">
                                    {{ $announcement->priority->getLabel() }}
                                </span>
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="font-display text-sm font-bold truncate">
                                            {{ $announcement->title }}
                                        </h4>
                                        <span class="text-[11px] opacity-75 font-mono">
                                            {{ $announcement->published_at->translatedFormat('d M Y') }}
                                        </span>
                                    </div>
                                    <div class="text-xs prose dark:prose-invert max-w-none leading-relaxed opacity-90">
                                        {!! $announcement->content !!}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- Feature Toggle: STCW / IMO Quick Search Bar --}}
            @if (\App\Models\SystemSetting::isFeatureEnabled('pencarian_materi_stcw_imo'))
                <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-4 shadow-sm space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#395F95] dark:text-[#FFC665]">
                                <x-heroicon-m-magnifying-glass class="w-4 h-4" />
                            </div>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="searchQuery"
                                placeholder="Pencarian Cepat Materi & Diagram Maritim STCW / IMO (contoh: SOLAS, Kaidah 15, EPIRB, Lifebuoy)..."
                                class="w-full pl-10 pr-4 py-2.5 text-xs rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF]/70 dark:bg-[#071426] text-[#001026] dark:text-white placeholder-slate-400 focus:ring-2 focus:ring-[#395F95] dark:focus:ring-[#FFC665] transition-all"
                            />
                            @if (filled($this->searchQuery))
                                <button
                                    type="button"
                                    wire:click="$set('searchQuery', '')"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-white"
                                >
                                    <x-heroicon-m-x-circle class="w-4 h-4" />
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0 text-[11px] font-semibold text-[#44474E] dark:text-[#94B8E8]">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555]">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Pencarian Cepat STCW Aktif</span>
                            </span>
                        </div>
                    </div>

                    {{-- Search Results Dropdown / Panel --}}
                    @if (filled($this->searchQuery))
                        <div class="pt-2 border-t border-[#E5EEFF] dark:border-[#1E3555] space-y-2">
                            <div class="flex items-center justify-between text-xs font-bold text-[#001026] dark:text-white">
                                <span>Hasil Temuan Modul ({{ $this->searchResults->count() }} Sub-Topik Ditemukan):</span>
                                <span class="text-[11px] font-normal text-slate-500">Kata kunci: &ldquo;{{ $this->searchQuery }}&rdquo;</span>
                            </div>

                            @if ($this->searchResults->isEmpty())
                                <div class="py-4 text-center text-xs text-slate-500 dark:text-slate-400 bg-[#EFF4FF]/50 dark:bg-[#071426]/50 rounded-lg">
                                    Tidak ditemukan modul teori, istilah regulasi, atau ilustrasi maritim yang cocok dengan kata kunci tersebut.
                                </div>
                            @else
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 max-h-64 overflow-y-auto pr-1">
                                    @foreach ($this->searchResults as $res)
                                        <div
                                            wire:click="selectSearchResult({{ $res['sub_topic_id'] }})"
                                            class="p-3 rounded-lg border border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF]/50 hover:bg-[#DCE9FF] dark:bg-[#071426] dark:hover:bg-[#132032] transition-colors cursor-pointer group space-y-1"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665]">
                                                    {{ $res['topic_title'] }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white dark:bg-[#0B1A2E] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800">
                                                    {{ $res['match_type'] }}
                                                </span>
                                            </div>
                                            <div class="font-bold text-xs text-[#001026] dark:text-white group-hover:text-[#395F95] dark:group-hover:text-[#FFC665]">
                                                {{ $res['sub_topic_title'] }} &rarr;
                                            </div>
                                            <div class="text-[11px] text-slate-600 dark:text-slate-400 line-clamp-2">
                                                {{ $res['snippet'] }}
                                            </div>
                                            @if ($res['illustration_count'] > 0)
                                                <div class="text-[10px] text-amber-700 dark:text-amber-400 font-semibold pt-0.5">
                                                    &bull; Menyertakan {{ $res['illustration_count'] }} Ilustrasi Teknis
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- Main Workspace Grid: Left Syllabus Tree / Right Reader & Assessment --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Column: Syllabus Tree + Quick Cadet Card --}}
                <div class="lg:col-span-4 space-y-4 lg:sticky lg:top-20">
                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-4 shadow-sm">
                        <div class="flex items-center justify-between gap-2 pb-3 mb-3 border-b border-[#E5EEFF] dark:border-[#1E3555]">
                            <div>
                                <h3 class="font-display text-sm font-bold text-[#001026] dark:text-white">
                                    Struktur Modul DKP
                                </h3>
                                <p class="text-[11px] text-[#44474E] dark:text-[#94B8E8]">
                                    Navigasi berjenjang sesuai jadwal WITA
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#E5EEFF] dark:bg-[#132032] text-[#001026] dark:text-[#FFC665] text-[11px] font-bold tabular-nums">
                                {{ $totalModules }} Unit
                            </span>
                        </div>

                        <div class="space-y-3">
                            @foreach ($course->topics as $topicIndex => $topic)
                                <div class="rounded-xl border border-[#E5EEFF] dark:border-[#1E3555] bg-[#EFF4FF]/70 dark:bg-[#071426] p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0B2545] dark:text-[#FFC665]">
                                            BAB {{ str_pad((string) ($topicIndex + 1), 2, '0', STR_PAD_LEFT) }}: {{ $topic->title }}
                                        </span>
                                    </div>

                                    <div class="space-y-1.5">
                                        @foreach ($topic->subTopics as $subTopic)
                                            @php
                                                $statusInfo = $statuses->firstWhere('sub_topic.id', $subTopic->id);
                                                $isSelected = ! $isTakingFinalExam && $selectedSubTopicId === $subTopic->id;
                                                $statusCode = $statusInfo['status']->value ?? 'terkunci_jadwal';
                                                $unlockAt = $statusInfo['unlock_at'] ?? null;
                                            @endphp

                                            <button
                                                type="button"
                                                wire:click="selectSubTopic({{ $subTopic->id }})"
                                                class="w-full text-left p-2.5 rounded-lg text-xs transition-all flex items-start justify-between gap-2 cursor-pointer {{ $isSelected ? 'bg-[#0B2545] dark:bg-[#132032] text-white font-semibold shadow-sm ring-2 ring-[#C59B27] dark:ring-[#FFC665]' : 'bg-white dark:bg-[#0B1A2E] hover:bg-[#DCE9FF]/50 dark:hover:bg-[#0E223D] text-[#0B1C30] dark:text-[#D6E3FC] border border-[#DCE9FF]/70 dark:border-[#1E3555]' }}"
                                            >
                                                <div class="min-w-0 flex-1">
                                                    <div class="truncate {{ $statusCode === 'selesai_lulus' && ! $isSelected ? 'text-[#44474E] dark:text-[#94B8E8]' : '' }}">
                                                        {{ $subTopic->title }}
                                                    </div>
                                                    @if ($statusCode === 'terkunci_jadwal' && $unlockAt !== null)
                                                        <div class="text-[10px] mt-0.5 font-mono tabular-nums {{ $isSelected ? 'text-[#D5E3FF]' : 'text-[#395F95] dark:text-[#94B8E8]' }}">
                                                            Buka: {{ $unlockAt->format('d M Y H:i') }} WITA
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="shrink-0 mt-0.5">
                                                    @if ($statusCode === 'selesai_lulus')
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                            Selesai
                                                        </span>
                                                    @elseif ($statusCode === 'terbuka')
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#395F95] text-white dark:bg-[#395F95] dark:text-white">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-[#EEC14B] animate-ping"></span>
                                                            Terbuka
                                                        </span>
                                                    @elseif ($statusCode === 'menunggu_penilaian')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-[#FFC665]/20 dark:text-[#FFC665]">
                                                            Menunggu Nilai
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#E5EEFF] text-[#44474E] dark:bg-[#030C18] dark:text-[#94B8E8]">
                                                            Terkunci
                                                        </span>
                                                    @endif
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            {{-- Final Exam Button --}}
                            @if ($course->finalExam)
                                @php $examAccess = $this->finalExamAccessStatus; @endphp
                                <button
                                    type="button"
                                    wire:click="openFinalExam"
                                    class="w-full text-left p-3.5 rounded-xl border text-xs font-bold transition-all flex items-center justify-between gap-2 cursor-pointer {{ $isTakingFinalExam ? 'bg-[#C59B27] dark:bg-[#FFC665] text-white dark:text-[#432C00] border-[#C59B27] dark:border-[#FFC665] shadow-md' : ($examAccess['is_accessible'] ? 'border-[#C59B27]/50 dark:border-[#FFC665]/40 bg-[#FFDF98]/35 dark:bg-[#FFC665]/10 text-[#0B2545] dark:text-[#FFC665] hover:bg-[#FFDF98]/60 dark:hover:bg-[#FFC665]/20' : 'border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#071426] text-[#44474E] dark:text-[#94B8E8]') }}"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                        </svg>
                                        <div>
                                            <div class="leading-tight">Ujian Akhir Diklat</div>
                                            <div class="text-[10px] font-normal opacity-80">Evaluasi Komprehensif CBT &amp; Praktik</div>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold {{ $isTakingFinalExam ? 'bg-white/20 text-current' : ($examAccess['is_accessible'] ? 'bg-[#0B2545] text-white dark:bg-[#FFC665] dark:text-[#432C00]' : 'bg-[#DCE9FF] text-[#44474E] dark:bg-[#132032] dark:text-[#94B8E8]') }}">
                                        {{ $examAccess['is_accessible'] ? 'Evaluasi' : 'Terkunci' }}
                                    </span>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Quick Cadet Identity Card --}}
                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#0B1A2E] p-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-[#0B2545] dark:bg-[#132032] text-[#EEC14B] dark:text-[#FFC665] flex items-center justify-center shrink-0 font-display font-bold text-sm">
                                {{ strtoupper(substr((string) ($taruna?->name ?? 'T'), 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-[#44474E] dark:text-[#94B8E8]">
                                    Nomor Induk Taruna (NIT)
                                </span>
                                <span class="block text-xs font-bold font-mono tabular-nums text-[#001026] dark:text-white truncate">
                                    {{ $taruna?->identity_number ?: '-' }}
                                </span>
                                <span class="block text-[11px] text-[#44474E] dark:text-[#94B8E8] truncate">
                                    {{ $taruna?->name }}
                                </span>
                            </div>
                        </div>
                        <a
                            href="{{ \App\Filament\Taruna\Pages\TarunaGradeReportPage::getUrl(panel: 'taruna') }}"
                            class="shrink-0 text-[11px] font-bold text-[#395F95] dark:text-[#FFC665] hover:underline"
                        >
                            Transkrip &rarr;
                        </a>
                    </div>
                </div>

                {{-- Right Column: Final Exam OR Sub-Topic Reader + Practice + Quiz --}}
                <div class="lg:col-span-8 space-y-6">
                    @if ($isTakingFinalExam && $course->finalExam)
                        @php
                            $finalExam = $course->finalExam;
                            $examAccess = $this->finalExamAccessStatus;
                            $existingExamAttempt = \App\Models\FinalExamAttempt::query()
                                ->where('final_exam_id', $finalExam->id)
                                ->where('cohort_id', $cohort->id)
                                ->where('user_id', auth()->id())
                                ->latest('id')
                                ->first();
                            $examQuestionCount = $finalExam->questions->count();
                            $examDurationMin = max(0, (int) ($finalExam->duration_minutes ?? 0));
                            $examDeadlineIso = $examStartedAt !== null && $examDurationMin > 0
                                ? \Carbon\CarbonImmutable::parse($examStartedAt, 'Asia/Makassar')->addMinutes($examDurationMin)->toIso8601String()
                                : null;
                        @endphp

                        @if (! $examAccess['is_accessible'])
                            <div class="rounded-xl border border-rose-200 dark:border-rose-900/50 bg-rose-50/80 dark:bg-rose-950/30 p-6 flex items-start gap-3">
                                <svg class="w-6 h-6 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-3.5a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>
                                    <h4 class="font-display text-sm font-bold text-rose-900 dark:text-rose-200">
                                        Ujian Akhir Belum Terbuka
                                    </h4>
                                    <p class="text-xs text-rose-700 dark:text-rose-300 mt-1">
                                        {{ $examAccess['reason'] }}
                                    </p>
                                </div>
                            </div>
                        @else
                            {{-- Screen 4 Command HUD for Final Exam --}}
                            <div class="rounded-xl bg-[#0B2545] dark:bg-[#030C18] border border-[#1E3555] text-white p-5 sm:p-6 shadow-md space-y-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                    <div class="space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#395F95] text-white text-[10px] font-bold uppercase tracking-wider">
                                                Evaluasi Akhir Kompetensi CBT
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#302300] text-[#FFDF98] text-[10px] font-bold">
                                                Standar STCW &bull; WITA (UTC+8)
                                            </span>
                                        </div>
                                        <h3 class="font-display text-xl font-extrabold text-white">
                                            {{ $finalExam->title }}
                                        </h3>
                                        @if ($finalExam->description)
                                            <p class="text-xs text-[#B1C7F0]">
                                                {{ $finalExam->description }}
                                            </p>
                                        @endif
                                        <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-[#D5E3FF] pt-1 tabular-nums">
                                            <span>Passing Grade: <strong class="text-[#FFC665]">{{ $finalExam->passing_grade }}</strong></span>
                                            <span>&bull;</span>
                                            <span>Durasi: {{ $finalExam->duration_minutes }} Menit</span>
                                            <span>&bull;</span>
                                            <span>Bobot PG: {{ $finalExam->pg_weight }}%</span>
                                            <span>&bull;</span>
                                            <span>Bobot Esai: {{ $finalExam->essay_weight }}%</span>
                                            @if ($finalExam->has_practice_component)
                                                <span>&bull;</span>
                                                <span>Bobot Praktik: {{ $finalExam->practice_weight }}%</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($existingExamAttempt === null || ($existingExamAttempt->is_passed !== true && $existingExamAttempt->grading_status !== \App\Enums\GradingStatus::PendingReview))
                                        @if (\App\Models\SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && $examDurationMin > 0 && $examDeadlineIso !== null)
                                            <div
                                                wire:key="exam-timer-{{ $finalExam->id }}-{{ $examStartedAt }}"
                                                x-data="{
                                                    deadline: Date.parse(@js($examDeadlineIso)),
                                                    totalSeconds: {{ $examDurationMin * 60 }},
                                                    remaining: {{ $examDurationMin * 60 }},
                                                    timer: null,
                                                    init() {
                                                        this.tick();
                                                        this.timer = setInterval(() => this.tick(), 1000);
                                                    },
                                                    destroy() {
                                                        if (this.timer) clearInterval(this.timer);
                                                    },
                                                    tick() {
                                                        const diff = Math.max(0, Math.floor((this.deadline - Date.now()) / 1000));
                                                        this.remaining = diff;
                                                    },
                                                    formatted() {
                                                        const mins = Math.floor(this.remaining / 60);
                                                        const secs = this.remaining % 60;
                                                        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                                                    },
                                                    pct() {
                                                        if (this.totalSeconds <= 0) return 0;
                                                        return Math.min(100, Math.max(0, Math.round((this.remaining / this.totalSeconds) * 100)));
                                                    }
                                                }"
                                                class="bg-[#001026]/80 border border-[#1E3555] p-3.5 rounded-xl min-w-[230px] shrink-0"
                                            >
                                                <div class="flex items-center justify-between text-[11px] uppercase font-bold tracking-wider text-[#B1C7F0]">
                                                    <span>Sisa Waktu Ujian</span>
                                                    <span class="font-mono text-base text-[#FFC665] tabular-nums" x-text="formatted()"></span>
                                                </div>
                                                <div class="w-full bg-white/10 h-2 rounded-full mt-2 overflow-hidden">
                                                    <div class="bg-[#EEC14B] dark:bg-[#FFC665] h-full transition-all duration-1000" :style="'width: ' + pct() + '%'"></div>
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            @if ($existingExamAttempt !== null && ($existingExamAttempt->is_passed === true || $existingExamAttempt->grading_status === \App\Enums\GradingStatus::PendingReview))
                                @if ($existingExamAttempt->is_passed)
                                    {{-- Screen 6 Score Ring Result Card for Final Exam --}}
                                    @php
                                        $examScore = max(0.0, min(100.0, (float) ($existingExamAttempt->total_score ?? 0)));
                                        $examRingOffset = round(326.73 * (1 - ($examScore / 100)), 2);
                                    @endphp
                                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm relative overflow-hidden">
                                        <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-[#0B2545] via-[#C59B27] to-[#0B2545]"></div>
                                        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                                            <div class="md:col-span-5 flex flex-col items-center text-center">
                                                <span class="text-[11px] uppercase tracking-wider font-bold text-[#44474E] dark:text-[#94B8E8] mb-2">
                                                    Skor Akhir Ujian CBT
                                                </span>
                                                <div class="relative w-44 h-44 flex items-center justify-center">
                                                    <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                                                        <circle class="text-[#E5EEFF] dark:text-[#132032]" cx="60" cy="60" fill="none" r="52" stroke="currentColor" stroke-width="10"></circle>
                                                        <circle
                                                            class="text-[#0B2545] dark:text-[#FFC665] transition-all duration-1000 ease-out"
                                                            cx="60"
                                                            cy="60"
                                                            fill="none"
                                                            r="52"
                                                            stroke="currentColor"
                                                            stroke-dasharray="326.73"
                                                            stroke-dashoffset="{{ $examRingOffset }}"
                                                            stroke-linecap="round"
                                                            stroke-width="10"
                                                        ></circle>
                                                    </svg>
                                                    <div class="absolute inset-0 flex flex-col items-center justify-center tabular-nums">
                                                        <span class="font-display text-4xl font-black text-[#0B2545] dark:text-white leading-none">
                                                            {{ number_format($examScore, 1) }}
                                                        </span>
                                                        <span class="text-[11px] text-[#44474E] dark:text-[#94B8E8] mt-1">dari 100.0</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="md:col-span-7 space-y-3">
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FFDF98] text-[#251A00] text-[11px] font-bold uppercase tracking-wider">
                                                    LULUS KOMPETENSI (COMPETENT)
                                                </span>
                                                <h4 class="font-display text-lg font-extrabold text-[#001026] dark:text-white">
                                                    Selamat, Anda telah LULUS Ujian Akhir!
                                                </h4>
                                                <p class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-relaxed">
                                                    Nilai Akhir: <strong class="font-mono text-[#001026] dark:text-[#FFC665]">{{ $existingExamAttempt->total_score }}</strong>
                                                    (melampaui batas minimum kelulusan {{ $finalExam->passing_grade }} sesuai standar STCW).
                                                </p>

                                                <div class="flex flex-wrap items-center gap-2 pt-2">
                                                    <a
                                                        href="{{ \App\Filament\Taruna\Pages\TarunaGradeReportPage::getUrl(panel: 'taruna') }}"
                                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-bold bg-[#0B2545] hover:bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] transition-colors"
                                                    >
                                                        <span>Lihat Transkrip &amp; Cetak Berita Acara</span>
                                                    </a>
                                                    @if ($existingExamAttempt->practice_file_path)
                                                        <a
                                                            href="{{ route('submission.final-exam.download', $existingExamAttempt) }}"
                                                            target="_blank"
                                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#E5EEFF] hover:bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#D6E3FC] transition-colors"
                                                        >
                                                            <span>Unduh Berkas Praktik ({{ $existingExamAttempt->practice_original_filename ?: basename($existingExamAttempt->practice_file_path) }})</span>
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-950/30 p-5 text-sm text-amber-900 dark:text-amber-200 space-y-2">
                                        <div>
                                            <strong>Ujian Akhir Anda telah dikirim</strong> dan sedang menunggu koreksi komponen esai/praktik oleh Dosen Pengampu.
                                        </div>
                                        @if ($existingExamAttempt->practice_file_path)
                                            <div>
                                                <a
                                                    href="{{ route('submission.final-exam.download', $existingExamAttempt) }}"
                                                    target="_blank"
                                                    class="text-xs font-semibold underline text-[#134074] dark:text-[#FFC665]"
                                                >
                                                    Unduh Berkas Praktik Ujian ({{ $existingExamAttempt->practice_original_filename ?: basename($existingExamAttempt->practice_file_path) }})
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @else
                                {{-- Screen 4 & 5: Two-Column Final Exam CBT Form + Navigator + Confirmation Modal --}}
                                <form
                                    wire:submit.prevent="submitFinalExam"
                                    wire:key="exam-cbt-form-{{ $finalExam->id }}"
                                    x-data="{
                                        flagged: {},
                                        answered: {},
                                        showConfirmModal: false,
                                        toggleFlag(id) {
                                            this.flagged[id] = !this.flagged[id];
                                        },
                                        refreshAnswered() {
                                            const map = {};
                                            this.$el.querySelectorAll('[data-exam-q]').forEach((el) => {
                                                const qId = el.getAttribute('data-exam-q');
                                                const checkedRadio = el.querySelector('input[type=radio]:checked');
                                                const textarea = el.querySelector('textarea');
                                                map[qId] = Boolean(checkedRadio) || Boolean(textarea && textarea.value.trim().length > 0);
                                            });
                                            this.answered = map;
                                        },
                                        answeredCount() {
                                            return Object.values(this.answered).filter(Boolean).length;
                                        },
                                        flaggedCount() {
                                            return Object.values(this.flagged).filter(Boolean).length;
                                        },
                                        scrollToQ(num) {
                                            const target = document.getElementById('exam-q-' + num);
                                            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                        }
                                    }"
                                    x-init="refreshAnswered()"
                                    @change="refreshAnswered()"
                                    @input="refreshAnswered()"
                                    class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start"
                                >
                                    <div class="xl:col-span-8 space-y-4">
                                        @if ($finalExam->has_practice_component)
                                            <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#0B1A2E] p-5 space-y-3">
                                                <div class="flex items-center justify-between gap-2">
                                                    <label for="exam-practice-file" class="block text-sm font-bold text-[#001026] dark:text-white">
                                                        Komponen Praktik Ujian Akhir (Wajib Diunggah)
                                                    </label>
                                                    <span class="px-2 py-0.5 rounded-full bg-[#395F95] text-white text-[10px] font-bold">
                                                        Bobot {{ $finalExam->practice_weight }}%
                                                    </span>
                                                </div>
                                                <p class="text-xs text-[#44474E] dark:text-[#94B8E8]">
                                                    Silakan unggah berkas laporan evaluasi praktik akhir (PDF, JPG, PNG, atau DOCX maks 20 MB).
                                                </p>
                                                <div class="rounded-lg border border-dashed border-[#395F95]/50 dark:border-[#1E3555] bg-white dark:bg-[#071426] p-4">
                                                    <input id="exam-practice-file" type="file" wire:model="examPracticeFile" class="text-xs text-[#0B1C30] dark:text-[#D6E3FC] w-full" />
                                                    <div wire:loading wire:target="examPracticeFile" class="text-[11px] font-semibold text-[#395F95] dark:text-[#FFC665] mt-2">
                                                        Mengunggah berkas praktik ke server...
                                                    </div>
                                                </div>
                                                @error('examPracticeFile')
                                                    <div class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endif

                                        @php $finalExamQuestions = $this->getFinalExamQuestions($finalExam); @endphp
                                        @foreach ($finalExamQuestions as $qIndex => $question)
                                            <div
                                                id="exam-q-{{ $qIndex + 1 }}"
                                                data-exam-q="{{ $question->id }}"
                                                class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-5 shadow-sm space-y-4"
                                            >
                                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E5EEFF] dark:border-[#1E3555]">
                                                    <div class="flex items-center gap-2">
                                                        <span class="font-display font-bold text-sm text-[#001026] dark:text-white">
                                                            Soal {{ $qIndex + 1 }}
                                                        </span>
                                                        <span class="px-2 py-0.5 rounded bg-[#E5EEFF] dark:bg-[#132032] text-[#395F95] dark:text-[#94B8E8] text-[10px] font-bold">
                                                            {{ $question->question_type === \App\Enums\QuestionType::MultipleChoice ? 'Pilihan Ganda' : 'Esai Reflektif' }}
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <button
                                                            type="button"
                                                            @click="toggleFlag({{ $question->id }})"
                                                            :class="flagged[{{ $question->id }}] ? 'bg-[#EEC14B] text-[#251A00]' : 'bg-[#EFF4FF] dark:bg-[#071426] text-[#44474E] dark:text-[#94B8E8]'"
                                                            class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors cursor-pointer"
                                                        >
                                                            <span x-text="flagged[{{ $question->id }}] ? 'Ditandai Ragu' : 'Tandai Ragu-Ragu'"></span>
                                                        </button>
                                                        <span class="text-xs font-mono font-bold text-[#44474E] dark:text-[#94B8E8] tabular-nums">
                                                            {{ $question->max_score }} Poin
                                                        </span>
                                                    </div>
                                                </div>

                                                <p class="text-sm text-[#0B1C30] dark:text-[#D6E3FC] font-medium leading-relaxed">
                                                    {{ $question->prompt }}
                                                </p>

                                                @if ($question->question_type === \App\Enums\QuestionType::MultipleChoice)
                                                    <div class="space-y-2">
                                                        @php $examOptions = $this->getQuestionOptions($question, $finalExam); @endphp
                                                        @foreach ($examOptions as $optKey => $optVal)
                                                            <label class="flex items-start gap-3 p-3 rounded-xl border border-[#E5EEFF] dark:border-[#1E3555] bg-[#F8F9FF] dark:bg-[#071426] hover:bg-[#EFF4FF] dark:hover:bg-[#0E223D] cursor-pointer text-xs transition-colors">
                                                                <input
                                                                    type="radio"
                                                                    name="exam_mc_{{ $question->id }}"
                                                                    value="{{ $optKey }}"
                                                                    wire:model="examMcAnswers.{{ $question->id }}"
                                                                    class="mt-0.5 text-[#0B2545] focus:ring-[#395F95]"
                                                                />
                                                                <span class="font-bold text-[#001026] dark:text-[#FFC665]">{{ $optKey }}.</span>
                                                                <span class="text-[#0B1C30] dark:text-[#D6E3FC] leading-relaxed">{{ $optVal }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    @error('examMcAnswers.' . $question->id)
                                                        <div class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</div>
                                                    @enderror
                                                @else
                                                    <textarea
                                                        wire:model="examEssayAnswers.{{ $question->id }}"
                                                        rows="3"
                                                        placeholder="Ketik jawaban penjelasan Anda secara rinci sesuai prosedur STCW..."
                                                        class="w-full text-xs rounded-lg border border-[#C4C6CF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#071426] text-[#0B1C30] dark:text-[#D6E3FC] p-3 focus:ring-[#395F95]"
                                                    ></textarea>
                                                    @error('examEssayAnswers.' . $question->id)
                                                        <div class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</div>
                                                    @enderror
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- Right Sticky Question Navigator --}}
                                    <div class="xl:col-span-4 space-y-4 xl:sticky xl:top-20">
                                        <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-4 shadow-sm space-y-4">
                                            <div class="flex items-center justify-between">
                                                <h4 class="font-display text-sm font-bold text-[#001026] dark:text-white">
                                                    Lembar Jawaban Ujian
                                                </h4>
                                                <span class="text-[11px] font-mono font-semibold text-[#44474E] dark:text-[#94B8E8] tabular-nums">
                                                    {{ $examQuestionCount }} Butir
                                                </span>
                                            </div>

                                            <div class="grid grid-cols-2 gap-1.5 text-[11px] tabular-nums">
                                                <div class="flex items-center gap-1.5 bg-[#EFF4FF] dark:bg-[#071426] p-1.5 rounded">
                                                    <span class="w-2.5 h-2.5 rounded bg-[#395F95] shrink-0"></span>
                                                    <span class="text-[#44474E] dark:text-[#94B8E8]">Terjawab (<span x-text="answeredCount()">0</span>)</span>
                                                </div>
                                                <div class="flex items-center gap-1.5 bg-[#EFF4FF] dark:bg-[#071426] p-1.5 rounded">
                                                    <span class="w-2.5 h-2.5 rounded bg-[#EEC14B] shrink-0"></span>
                                                    <span class="text-[#44474E] dark:text-[#94B8E8]">Ragu (<span x-text="flaggedCount()">0</span>)</span>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-5 gap-1.5 p-2 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] max-h-60 overflow-y-auto tabular-nums">
                                                @foreach ($finalExamQuestions as $qIndex => $question)
                                                    <button
                                                        type="button"
                                                        @click="scrollToQ({{ $qIndex + 1 }})"
                                                        :class="flagged[{{ $question->id }}]
                                                            ? 'bg-[#EEC14B] text-[#251A00] font-bold'
                                                            : (answered[{{ $question->id }}]
                                                                ? 'bg-[#395F95] text-white font-bold'
                                                                : 'bg-[#DCE9FF] dark:bg-[#132032] text-[#44474E] dark:text-[#94B8E8]')"
                                                        class="h-8 rounded text-xs transition-colors cursor-pointer"
                                                    >
                                                        {{ $qIndex + 1 }}
                                                    </button>
                                                @endforeach
                                            </div>

                                            <button
                                                type="button"
                                                @click="refreshAnswered(); showConfirmModal = true"
                                                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-[#0B2545] hover:bg-[#001026] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors shadow cursor-pointer"
                                            >
                                                Kirim Jawaban Ujian Akhir
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Screen 5: Confirmation Modal Inside Form --}}
                                    <div
                                        x-show="showConfirmModal"
                                        x-cloak
                                        @keydown.escape.window="showConfirmModal = false"
                                        class="fixed inset-0 z-50 flex items-center justify-center bg-[#001026]/75 backdrop-blur-sm p-4"
                                    >
                                        <div class="bg-white dark:bg-[#0B1A2E] border border-[#DCE9FF] dark:border-[#1E3555] rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                                            <div class="bg-[#0B2545] dark:bg-[#030C18] text-white px-5 py-4 flex items-center justify-between">
                                                <div>
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#FFC665]">Konfirmasi STCW</span>
                                                    <h3 class="font-display text-base font-bold">Kirim Jawaban Ujian Akhir?</h3>
                                                </div>
                                                <button type="button" @click="showConfirmModal = false" class="text-white/70 hover:text-white cursor-pointer">&times;</button>
                                            </div>
                                            <div class="p-5 space-y-4">
                                                <p class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-relaxed">
                                                    Pastikan seluruh komponen soal dan berkas praktik akhir sudah diperiksa sebelum dikirim ke server penilaian LENTERA.
                                                </p>
                                                <div class="grid grid-cols-3 gap-2 text-center tabular-nums">
                                                    <div class="p-2.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426]">
                                                        <div class="text-base font-bold text-[#001026] dark:text-white">{{ $examQuestionCount }}</div>
                                                        <div class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">Total Soal</div>
                                                    </div>
                                                    <div class="p-2.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426]">
                                                        <div class="text-base font-bold text-[#395F95] dark:text-[#94B8E8]" x-text="answeredCount()">0</div>
                                                        <div class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">Terjawab</div>
                                                    </div>
                                                    <div class="p-2.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426]">
                                                        <div class="text-base font-bold text-[#AE860D] dark:text-[#FFC665]" x-text="flaggedCount()">0</div>
                                                        <div class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">Ragu-Ragu</div>
                                                    </div>
                                                </div>
                                                <div class="flex items-center justify-end gap-2 pt-2">
                                                    <button
                                                        type="button"
                                                        @click="showConfirmModal = false"
                                                        class="px-4 py-2 rounded-lg text-xs font-bold bg-[#E5EEFF] text-[#001026] dark:bg-[#132032] dark:text-[#D6E3FC] cursor-pointer"
                                                    >
                                                        Periksa Kembali
                                                    </button>
                                                    <button
                                                        type="submit"
                                                        @click="showConfirmModal = false"
                                                        class="px-4 py-2 rounded-lg text-xs font-bold bg-[#0B2545] hover:bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] cursor-pointer"
                                                    >
                                                        Ya, Kumpulkan Sekarang
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        @endif
                    @else
                        {{-- Sub-Topic Reader View --}}
                        @php
                            $subTopic = $this->selectedSubTopic;
                            $statusInfo = $subTopic ? $statuses->firstWhere('sub_topic.id', $subTopic->id) : null;
                            $isAccessible = $statusInfo['is_accessible'] ?? false;
                        @endphp

                        @if (! $subTopic)
                            <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-8 text-center text-sm text-[#44474E] dark:text-[#94B8E8]">
                                Silakan pilih modul sub-topik pada menu di sebelah kiri untuk mulai membaca.
                            </div>
                        @elseif (! $isAccessible)
                            {{-- Locked State Security Guard: NEVER expose material, practice form, or quiz questions --}}
                            <div class="rounded-xl border border-rose-200 dark:border-rose-900/50 bg-rose-50/80 dark:bg-rose-950/30 p-6 flex items-start gap-4 shadow-sm">
                                <div class="w-11 h-11 rounded-xl bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-3.5a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div class="space-y-1">
                                    <div class="text-[11px] font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider">
                                        {{ $subTopic->topic?->title }}
                                    </div>
                                    <h3 class="font-display text-base font-bold text-rose-900 dark:text-rose-100">
                                        {{ $subTopic->title }}
                                    </h3>
                                    <h4 class="text-sm font-bold text-rose-800 dark:text-rose-200">
                                        Akses Modul Belum Terbuka (Terkunci Sesuai Aturan Sistem)
                                    </h4>
                                    <p class="text-xs text-rose-700 dark:text-rose-300 leading-relaxed">
                                        {{ $statusInfo['label'] ?? 'Modul ini belum dapat dipelajari.' }}
                                    </p>
                                </div>
                            </div>
                        @else
                            {{-- Screen 3: Material Reader Card --}}
                            <article
                                wire:key="material-reader-{{ $subTopic->id }}"
                                x-data="{ largeText: false }"
                                class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm space-y-6"
                            >
                                {{-- Reader Ribbon --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E5EEFF] dark:border-[#1E3555]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-md bg-[#D5E3FF] text-[#001C3B] dark:bg-[#132032] dark:text-[#FFC665] text-[10px] font-bold uppercase tracking-wider">
                                            MODUL PEMBELAJARAN TEORI
                                        </span>
                                        @if ($subTopic->has_mandatory_practice)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FFDF98] text-[#251A00] dark:bg-[#FFC665]/20 dark:text-[#FFC665]">
                                                Wajib Mengunggah Praktik Mandiri
                                            </span>
                                        @endif
                                    </div>

                                    <button
                                        type="button"
                                        @click="largeText = !largeText"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#EFF4FF] hover:bg-[#DCE9FF] dark:bg-[#071426] dark:hover:bg-[#0E223D] border border-[#DCE9FF] dark:border-[#1E3555] text-xs font-semibold text-[#001026] dark:text-[#D6E3FC] transition-colors cursor-pointer"
                                    >
                                        <span x-text="largeText ? 'Ukuran Teks: Besar' : 'Ukuran Teks: Normal'"></span>
                                    </button>
                                </div>

                                {{-- Reader Title --}}
                                <div>
                                    <div class="text-xs font-bold text-[#395F95] dark:text-[#FFC665] uppercase tracking-wider mb-1">
                                        {{ $subTopic->topic?->title }}
                                    </div>
                                    <h2 class="font-display text-2xl font-extrabold text-[#001026] dark:text-white tracking-tight">
                                        {{ $subTopic->title }}
                                    </h2>
                                    @if (\App\Models\SystemSetting::isFeatureEnabled('pemetaan_kompetensi_stcw_imo'))
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] text-[11px] font-semibold text-[#395F95] dark:text-[#94B8E8] mt-2">
                                            <x-heroicon-m-bookmark-square class="w-3.5 h-3.5 text-[#395F95] dark:text-[#FFC665]" />
                                            <span>Capaian KUP STCW: <strong>Sub-Topik {{ $subTopic->code }}</strong> — {{ $course->stcw_competence_code ?: 'Kecakapan Standar Maritim Internasional' }}</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- Structured Content --}}
                                @if ($subTopic->learningMaterial)
                                    <div
                                        :class="largeText ? 'text-base leading-loose' : 'text-sm leading-relaxed'"
                                        class="prose dark:prose-invert max-w-none text-[#0B1C30] dark:text-[#D6E3FC] pt-2 transition-all"
                                    >
                                        {!! nl2br(e($subTopic->learningMaterial->structured_content)) !!}
                                    </div>

                                    {{-- Illustrations Gallery --}}
                                    @if ($subTopic->learningMaterial->illustrations->isNotEmpty())
                                        <div class="space-y-4 pt-5 border-t border-[#E5EEFF] dark:border-[#1E3555]">
                                            <div class="flex items-center justify-between gap-2">
                                                <h4 class="font-display text-sm font-bold text-[#001026] dark:text-white flex items-center gap-2">
                                                    <svg class="w-4 h-4 text-[#C59B27] dark:text-[#FFC665]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                    </svg>
                                                    <span>Galeri Gambar &amp; Ilustrasi Teknis ({{ $subTopic->learningMaterial->illustrations->count() }} Ilustrasi)</span>
                                                </h4>
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                @foreach ($subTopic->learningMaterial->illustrations as $illust)
                                                    <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] overflow-hidden bg-[#EFF4FF] dark:bg-[#071426] group">
                                                        <img
                                                            src="{{ asset('storage/' . $illust->image_path) }}"
                                                            alt="{{ $illust->caption }}"
                                                            class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300"
                                                            loading="lazy"
                                                        />
                                                        <div class="p-3 bg-white dark:bg-[#0B1A2E] border-t border-[#E5EEFF] dark:border-[#1E3555]">
                                                            <div class="text-xs font-bold text-[#001026] dark:text-white">
                                                                {{ $illust->caption }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                {{-- Theory-Only Sub-Topic Completion Action --}}
                                @if ($subTopic->quiz === null && ! $subTopic->has_mandatory_practice)
                                    <div class="pt-4 border-t border-[#E5EEFF] dark:border-[#1E3555] flex flex-wrap items-center justify-between gap-4">
                                        @if ($statusInfo['is_passed'] ?? false)
                                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                Materi Ini Sudah Selesai Dipelajari
                                            </span>
                                        @else
                                            <span class="text-xs text-[#44474E] dark:text-[#94B8E8]">
                                                Modul ini berupa materi bacaan tanpa kuis/praktik wajib.
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="markSubTopicCompleted"
                                                class="px-4 py-2 rounded-lg text-xs font-bold text-white bg-[#0B2545] hover:bg-[#001026] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors shadow-sm cursor-pointer"
                                            >
                                                Tandai Materi Selesai Dipelajari
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </article>

                            {{-- Screens 7 & 8: Mandatory Practice Submission Card & Assessor Review Modal --}}
                            @if ($subTopic->has_mandatory_practice)
                                @php
                                    $lp = $statusInfo['latest_practice'] ?? null;
                                    $practiceSchedule = $statusInfo['practice_schedule'] ?? $statusInfo['schedule'] ?? null;
                                    $assessorName = $lp?->grader?->name ?? $practiceSchedule?->dosen?->name ?? ($leadInstructor?->name ?? 'Asesor Penguji DKP');
                                    $assessorNit = $lp?->grader?->identity_number ?? $practiceSchedule?->dosen?->identity_number ?? ($leadInstructor?->identity_number ?? '-');
                                    $facilityName = $lp?->schedule?->facility?->name ?? $practiceSchedule?->facility?->name ?? 'Laboratorium / Simulator Poltekpel Barombong';
                                @endphp
                                <section
                                    wire:key="practice-section-{{ $subTopic->id }}"
                                    x-data="{ showPracticeModal: false }"
                                    class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm space-y-5"
                                >
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665]">
                                                Praktik Lapangan Terapan
                                            </span>
                                            <h3 class="font-display text-base font-bold text-[#001026] dark:text-white flex items-center gap-2 mt-0.5">
                                                <span>Unggah Laporan / Bukti Praktik Mandiri</span>
                                            </h3>
                                        </div>
                                        @if ($lp !== null)
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $lp->is_passed ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' : ($lp->score !== null ? 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300' : 'bg-[#FFDF98] text-[#251A00] dark:bg-[#FFC665]/20 dark:text-[#FFC665]') }}">
                                                {{ $lp->is_passed ? 'Lulus Praktik' : ($lp->score !== null ? 'Belum Lulus' : 'Menunggu Penilaian') }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($practiceSchedule)
                                        <div class="p-3.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555] flex flex-wrap items-center justify-between gap-3 text-xs tabular-nums">
                                            <div>
                                                <span class="block text-[10px] uppercase tracking-wider font-semibold text-[#44474E] dark:text-[#94B8E8]">
                                                    Jadwal &amp; Lokasi Praktik Terdaftar
                                                </span>
                                                <span class="font-bold text-[#001026] dark:text-white">
                                                    {{ \Carbon\CarbonImmutable::parse($practiceSchedule->waktu_mulai)->setTimezone('Asia/Makassar')->format('d M Y • H:i') }} WITA
                                                </span>
                                                <span class="text-[#44474E] dark:text-[#94B8E8]">&bull; {{ $facilityName }}</span>
                                            </div>
                                            <div class="text-right">
                                                <span class="block text-[10px] uppercase tracking-wider font-semibold text-[#44474E] dark:text-[#94B8E8]">Asesor</span>
                                                <span class="font-semibold text-[#395F95] dark:text-[#FFC665]">{{ $assessorName }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($lp !== null)
                                        <div class="rounded-xl bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF] dark:border-[#1E3555] p-4 text-xs space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <span class="text-[#44474E] dark:text-[#94B8E8]">Berkas Terakhir Diunggah:</span>
                                                    <a
                                                        href="{{ route('submission.practice.download', $lp) }}"
                                                        target="_blank"
                                                        class="font-bold text-[#395F95] dark:text-[#FFC665] underline ml-1"
                                                    >
                                                        {{ $lp->original_filename ?: basename($lp->file_path) }}
                                                    </a>
                                                </div>
                                                <button
                                                    type="button"
                                                    @click="showPracticeModal = true"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0B2545] hover:bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] text-[11px] font-bold transition-colors cursor-pointer"
                                                >
                                                    <span>Lihat Detail Penilaian Asesor</span>
                                                </button>
                                            </div>
                                            @if ($lp->score !== null)
                                                <div class="tabular-nums text-[#0B1C30] dark:text-[#D6E3FC]">
                                                    Nilai dari Dosen: <strong class="font-mono">{{ $lp->score }}</strong>
                                                </div>
                                                @if ($lp->evaluation_notes)
                                                    <div class="text-[#44474E] dark:text-[#94B8E8]">
                                                        Catatan Dosen: <em>{{ $lp->evaluation_notes }}</em>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>

                                        {{-- Screen 8: Assessor Review Modal --}}
                                        <div
                                            x-show="showPracticeModal"
                                            x-cloak
                                            @keydown.escape.window="showPracticeModal = false"
                                            class="fixed inset-0 z-50 flex items-center justify-center bg-[#001026]/75 backdrop-blur-sm p-4 overflow-y-auto"
                                        >
                                            <div class="relative w-full max-w-3xl bg-white dark:bg-[#0B1A2E] border border-[#DCE9FF] dark:border-[#1E3555] rounded-2xl shadow-2xl overflow-hidden my-auto">
                                                <div class="h-1.5 w-full bg-gradient-to-r from-[#001026] via-[#395F95] to-[#EEC14B]"></div>
                                                <div class="px-6 py-4 bg-[#EFF4FF] dark:bg-[#030C18] flex items-start justify-between gap-4 border-b border-[#DCE9FF] dark:border-[#1E3555]">
                                                    <div>
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#0B2545] text-white dark:bg-[#FFC665] dark:text-[#432C00] mb-1">
                                                            Lembar Asesmen Praktik STCW
                                                        </span>
                                                        <h3 class="font-display text-base font-bold text-[#001026] dark:text-white">
                                                            Tinjauan Lembar Penilaian &amp; Catatan Asesor
                                                        </h3>
                                                        <p class="text-xs text-[#44474E] dark:text-[#94B8E8] mt-0.5">
                                                            {{ $subTopic->title }} &bull; {{ $facilityName }}
                                                        </p>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        @click="showPracticeModal = false"
                                                        class="p-1.5 rounded-lg text-[#44474E] dark:text-[#94B8E8] hover:bg-[#DCE9FF] dark:hover:bg-[#132032] cursor-pointer"
                                                    >
                                                        &times;
                                                    </button>
                                                </div>

                                                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        <div class="p-3.5 rounded-xl bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555]">
                                                            <span class="block text-[10px] font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665]">Taruna DKP Barombong</span>
                                                            <div class="text-sm font-bold text-[#001026] dark:text-white mt-0.5">{{ $taruna?->name ?? '-' }}</div>
                                                            <div class="text-xs font-mono text-[#44474E] dark:text-[#94B8E8] tabular-nums">
                                                                NIT: {{ $taruna?->identity_number ?: '-' }}
                                                            </div>
                                                        </div>
                                                        <div class="p-3.5 rounded-xl bg-[#EFF4FF] dark:bg-[#071426] border border-[#DCE9FF]/70 dark:border-[#1E3555]">
                                                            <span class="block text-[10px] font-bold uppercase tracking-wider text-[#AE860D] dark:text-[#FFC665]">Asesor Penguji Kepelautan</span>
                                                            <div class="text-sm font-bold text-[#001026] dark:text-white mt-0.5">{{ $assessorName }}</div>
                                                            <div class="text-xs font-mono text-[#44474E] dark:text-[#94B8E8] tabular-nums">
                                                                NIP/NIDN: {{ $assessorNit }}
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="rounded-xl bg-[#0B2545] dark:bg-[#030C18] border border-[#1E3555] text-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                        <div class="tabular-nums">
                                                            <span class="inline-block px-2 py-0.5 rounded bg-[#302300] text-[#FFC665] text-[10px] font-bold uppercase tracking-wider mb-1">
                                                                Hasil Akhir Asesmen Praktik
                                                            </span>
                                                            <div class="flex items-baseline gap-1.5">
                                                                <span class="font-display text-4xl font-black">
                                                                    {{ $lp->score !== null ? number_format((float) $lp->score, 2) : 'Menunggu' }}
                                                                </span>
                                                                @if ($lp->score !== null)
                                                                    <span class="text-sm text-[#B1C7F0]">/ 100</span>
                                                                @endif
                                                            </div>
                                                            <div class="text-xs text-[#D5E3FF] mt-1 font-semibold">
                                                                Status: {{ $lp->is_passed ? 'KOMPETEN (MEMENUHI SYARAT STCW)' : ($lp->score !== null ? 'PERLU REMEDIAL / UNGGAH ULANG' : 'DALAM PENINJAUAN ASESOR') }}
                                                            </div>
                                                        </div>
                                                        <div class="text-xs text-[#B1C7F0] sm:text-right space-y-1 tabular-nums">
                                                            <div>
                                                                Diunggah:
                                                                <strong class="text-white">
                                                                    {{ $lp->submitted_at ? \Carbon\CarbonImmutable::parse($lp->submitted_at)->setTimezone('Asia/Makassar')->format('d M Y, H:i').' WITA' : '-' }}
                                                                </strong>
                                                            </div>
                                                            <div>
                                                                Dinilai:
                                                                <strong class="text-white">
                                                                    {{ $lp->graded_at ? \Carbon\CarbonImmutable::parse($lp->graded_at)->setTimezone('Asia/Makassar')->format('d M Y, H:i').' WITA' : 'Menunggu Evaluasi' }}
                                                                </strong>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="rounded-xl bg-[#E5EEFF] dark:bg-[#132032] p-4 border-l-4 border-[#395F95] dark:border-[#FFC665] space-y-1">
                                                        <span class="block text-[11px] font-bold uppercase tracking-wider text-[#001026] dark:text-[#FFC665]">
                                                            Catatan Asesor &amp; Evaluasi Lapangan
                                                        </span>
                                                        <p class="text-xs italic text-[#0B1C30] dark:text-[#D6E3FC] leading-relaxed">
                                                            &ldquo;{{ $lp->evaluation_notes ?: 'Laporan praktik telah diterima di sistem LENTERA dan tercatat untuk evaluasi kompetensi oleh dosen pengampu.' }}&rdquo;
                                                        </p>
                                                    </div>
                                                </div>

                                                <div class="px-6 py-3.5 bg-[#EFF4FF] dark:bg-[#030C18] border-t border-[#DCE9FF] dark:border-[#1E3555] flex flex-wrap items-center justify-between gap-2">
                                                    <a
                                                        href="{{ route('submission.practice.download', $lp) }}"
                                                        target="_blank"
                                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-[#0B2545] text-white dark:bg-[#FFC665] dark:text-[#432C00] transition-colors"
                                                    >
                                                        <span>Unduh Berkas Asli</span>
                                                    </a>
                                                    <button
                                                        type="button"
                                                        @click="showPracticeModal = false"
                                                        class="px-4 py-2 rounded-lg text-xs font-bold bg-[#DCE9FF] text-[#001026] dark:bg-[#132032] dark:text-[#D6E3FC] cursor-pointer"
                                                    >
                                                        Tutup Pratinjau
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($lp?->is_passed !== true)
                                        <form wire:submit.prevent="submitPractice" class="space-y-4">
                                            <div class="border-2 border-dashed border-[#C4C6CF] dark:border-[#1E3555] hover:border-[#395F95] dark:hover:border-[#FFC665] rounded-xl p-6 text-center bg-[#EFF4FF]/60 dark:bg-[#071426] transition-colors">
                                                <div class="mx-auto w-11 h-11 rounded-full bg-white dark:bg-[#0B1A2E] text-[#395F95] dark:text-[#FFC665] flex items-center justify-center shadow-sm mb-2">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                    </svg>
                                                </div>
                                                <div class="text-xs font-bold text-[#001026] dark:text-white mb-2">
                                                    Unggah E-Jurnal / Bukti Laporan Praktik Mandiri
                                                </div>
                                                <input type="file" wire:model="practiceFile" class="text-xs text-[#0B1C30] dark:text-[#D6E3FC]" />
                                                <p class="text-[11px] text-[#44474E] dark:text-[#94B8E8] mt-2">
                                                    Format didukung: PDF, JPG, PNG, atau DOCX (Maksimal 20 MB)
                                                </p>
                                                <div wire:loading wire:target="practiceFile" class="text-[11px] font-bold text-[#395F95] dark:text-[#FFC665] mt-2">
                                                    Sedang mengunggah berkas ke server LENTERA...
                                                </div>
                                            </div>
                                            @error('practiceFile')
                                                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</div>
                                            @enderror
                                            <div class="flex justify-end">
                                                <button
                                                    type="submit"
                                                    class="px-5 py-2.5 rounded-lg text-xs font-bold text-white bg-[#0B2545] hover:bg-[#001026] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors shadow-sm cursor-pointer"
                                                >
                                                    Kirim Bukti Praktik
                                                </button>
                                            </div>
                                        </form>
                                    @endif
                                </section>
                            @endif

                            {{-- Screens 4, 5, 6: Quiz Section --}}
                            @if ($subTopic->quiz)
                                @php
                                    $quiz = $subTopic->quiz;
                                    $lqa = $statusInfo['latest_quiz_attempt'] ?? null;
                                    $attemptsList = \App\Models\QuizAttempt::query()
                                        ->where('quiz_id', $quiz->id)
                                        ->where('cohort_id', $cohort->id)
                                        ->where('user_id', auth()->id())
                                        ->orderByDesc('attempt_number')
                                        ->get();
                                    $attemptsUsed = $attemptsList->count();
                                    $quizLockedFromAttempt = ($lqa?->is_passed === true)
                                        || ($lqa?->grading_status === \App\Enums\GradingStatus::PendingReview)
                                        || ($quiz->max_attempts > 0 && $attemptsUsed >= $quiz->max_attempts);
                                    $quizQuestionCount = $quiz->questions->count();
                                    $quizDurationMin = max(0, (int) ($quiz->duration_minutes ?? 0));
                                    $quizDeadlineIso = $quizStartedAt !== null && $quizDurationMin > 0
                                        ? \Carbon\CarbonImmutable::parse($quizStartedAt, 'Asia/Makassar')->addMinutes($quizDurationMin)->toIso8601String()
                                        : null;
                                @endphp
                                <section class="space-y-4">
                                    {{-- Quiz Command Header --}}
                                    <div class="rounded-xl bg-[#0B2545] dark:bg-[#030C18] border border-[#1E3555] text-white p-5 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                        <div class="space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded-full bg-[#395F95] text-white text-[10px] font-bold uppercase tracking-wider">
                                                    Kuis CBT Sub-Topik
                                                </span>
                                                @if ($lqa !== null)
                                                    @if ($lqa->is_passed === true)
                                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">
                                                            Lulus Kuis (Skor: {{ $lqa->total_score }})
                                                        </span>
                                                    @elseif ($lqa->grading_status === \App\Enums\GradingStatus::PendingReview || $lqa->is_passed === null)
                                                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFC665]/20 text-[#FFC665] text-[10px] font-bold">
                                                            Menunggu Koreksi Esai (PG: {{ $lqa->auto_score ?? '-' }})
                                                        </span>
                                                    @else
                                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-500/20 text-rose-300 text-[10px] font-bold">
                                                            Belum Lulus (Skor: {{ $lqa->total_score }})
                                                        </span>
                                                    @endif
                                                @endif
                                            </div>
                                            <h3 class="font-display text-lg font-bold text-white">
                                                {{ $quiz->title }}
                                            </h3>
                                            <p class="text-[11px] text-[#B1C7F0] tabular-nums">
                                                Passing Grade: <strong class="text-[#FFC665]">{{ $quiz->passing_grade }}</strong>
                                                &bull; Durasi: {{ $quiz->duration_minutes }} Menit
                                                &bull; Percobaan: {{ $attemptsUsed }} / {{ $quiz->max_attempts }}
                                            </p>
                                        </div>

                                        @if (\App\Models\SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && ! $quizLockedFromAttempt && $quizDurationMin > 0 && $quizDeadlineIso !== null)
                                            <div
                                                wire:key="quiz-timer-{{ $quiz->id }}-{{ $quizStartedAt }}"
                                                x-data="{
                                                    deadline: Date.parse(@js($quizDeadlineIso)),
                                                    totalSeconds: {{ $quizDurationMin * 60 }},
                                                    remaining: {{ $quizDurationMin * 60 }},
                                                    timer: null,
                                                    init() {
                                                        this.tick();
                                                        this.timer = setInterval(() => this.tick(), 1000);
                                                    },
                                                    destroy() {
                                                        if (this.timer) clearInterval(this.timer);
                                                    },
                                                    tick() {
                                                        this.remaining = Math.max(0, Math.floor((this.deadline - Date.now()) / 1000));
                                                    },
                                                    formatted() {
                                                        const mins = Math.floor(this.remaining / 60);
                                                        const secs = this.remaining % 60;
                                                        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                                                    },
                                                    pct() {
                                                        if (this.totalSeconds <= 0) return 0;
                                                        return Math.min(100, Math.max(0, Math.round((this.remaining / this.totalSeconds) * 100)));
                                                    }
                                                }"
                                                class="bg-[#001026]/80 border border-[#1E3555] p-3 rounded-xl min-w-[200px] shrink-0"
                                            >
                                                <div class="flex items-center justify-between text-[10px] uppercase font-bold text-[#B1C7F0]">
                                                    <span>Sisa Waktu Kuis</span>
                                                    <span class="font-mono text-sm text-[#FFC665] tabular-nums" x-text="formatted()"></span>
                                                </div>
                                                <div class="w-full bg-white/10 h-1.5 rounded-full mt-1.5 overflow-hidden">
                                                    <div class="bg-[#EEC14B] dark:bg-[#FFC665] h-full transition-all duration-1000" :style="'width: ' + pct() + '%'"></div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    @if (\App\Models\SystemSetting::isFeatureEnabled('riwayat_kuis_dan_remedial') && $attemptsList->isNotEmpty())
                                        <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-4 shadow-sm space-y-3">
                                            <div class="flex items-center justify-between">
                                                <h4 class="text-xs font-bold uppercase tracking-wider text-[#395F95] dark:text-[#FFC665] flex items-center gap-1.5">
                                                    <x-heroicon-m-clock class="w-4 h-4" />
                                                    Riwayat Percobaan & Status Remedial Kuis
                                                </h4>
                                                <span class="text-[11px] text-[#44474E] dark:text-[#94B8E8]">
                                                    Passing Grade: <strong class="text-slate-900 dark:text-white font-mono">{{ $quiz->passing_grade }}</strong>
                                                </span>
                                            </div>
                                            <div class="overflow-x-auto">
                                                <table class="w-full text-left text-xs">
                                                    <thead class="bg-[#EFF4FF] dark:bg-[#071426] text-[#44474E] dark:text-[#94B8E8] uppercase text-[10px] font-bold">
                                                        <tr>
                                                            <th class="px-3 py-2 rounded-l-lg">Percobaan</th>
                                                            <th class="px-3 py-2">Waktu Selesai (WITA)</th>
                                                            <th class="px-3 py-2">Skor PG</th>
                                                            <th class="px-3 py-2">Skor Esai</th>
                                                            <th class="px-3 py-2">Nilai Total</th>
                                                            <th class="px-3 py-2 rounded-r-lg">Status Kelulusan</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                        @foreach ($attemptsList as $att)
                                                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                                                <td class="px-3 py-2.5 font-bold text-slate-900 dark:text-white">
                                                                    #{{ $att->attempt_number }}
                                                                </td>
                                                                <td class="px-3 py-2.5 text-[#44474E] dark:text-[#94B8E8] tabular-nums">
                                                                    {{ $att->submitted_at ? \Carbon\CarbonImmutable::parse($att->submitted_at)->setTimezone('Asia/Makassar')->format('d M Y, H:i') : '-' }} WITA
                                                                </td>
                                                                <td class="px-3 py-2.5 tabular-nums text-slate-700 dark:text-slate-300">
                                                                    {{ $att->auto_score !== null ? number_format((float) $att->auto_score, 1) : '-' }}
                                                                </td>
                                                                <td class="px-3 py-2.5 tabular-nums text-slate-700 dark:text-slate-300">
                                                                    {{ $att->essay_score !== null ? number_format((float) $att->essay_score, 1) : ($att->grading_status === \App\Enums\GradingStatus::PendingReview ? 'Menunggu' : '-') }}
                                                                </td>
                                                                <td class="px-3 py-2.5 font-mono font-bold text-slate-900 dark:text-white tabular-nums">
                                                                    {{ $att->total_score !== null ? number_format((float) $att->total_score, 1) : '-' }}
                                                                </td>
                                                                <td class="px-3 py-2.5">
                                                                    @if ($att->is_passed === true)
                                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                                            LULUS
                                                                        </span>
                                                                    @elseif ($att->grading_status === \App\Enums\GradingStatus::PendingReview || $att->is_passed === null)
                                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                                                                            MENUNGGU KOREKSI
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300">
                                                                            REMEDIAL
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($quizLockedFromAttempt)
                                        @if ($lqa?->is_passed === true)
                                            @php
                                                $quizScore = max(0.0, min(100.0, (float) ($lqa->total_score ?? 0)));
                                                $quizRingOffset = round(326.73 * (1 - ($quizScore / 100)), 2);
                                            @endphp
                                            <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-6 shadow-sm flex flex-col sm:flex-row items-center gap-6">
                                                <div class="relative w-32 h-32 flex items-center justify-center shrink-0">
                                                    <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                                                        <circle class="text-[#E5EEFF] dark:text-[#132032]" cx="60" cy="60" fill="none" r="52" stroke="currentColor" stroke-width="10"></circle>
                                                        <circle
                                                            class="text-[#0B2545] dark:text-[#FFC665]"
                                                            cx="60"
                                                            cy="60"
                                                            fill="none"
                                                            r="52"
                                                            stroke="currentColor"
                                                            stroke-dasharray="326.73"
                                                            stroke-dashoffset="{{ $quizRingOffset }}"
                                                            stroke-linecap="round"
                                                            stroke-width="10"
                                                        ></circle>
                                                    </svg>
                                                    <div class="absolute inset-0 flex flex-col items-center justify-center tabular-nums">
                                                        <span class="font-display text-2xl font-black text-[#0B2545] dark:text-white">{{ number_format($quizScore, 1) }}</span>
                                                        <span class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">/ 100</span>
                                                    </div>
                                                </div>
                                                <div class="space-y-1.5 text-center sm:text-left">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300 text-[10px] font-bold uppercase tracking-wider">
                                                        KOMPETEN &bull; LULUS KUIS
                                                    </span>
                                                    <p class="text-sm font-bold text-[#001026] dark:text-white">
                                                        Anda telah lulus kuis ini dengan nilai <strong class="font-mono">{{ $lqa->total_score }}</strong>.
                                                    </p>
                                                    <p class="text-xs text-[#44474E] dark:text-[#94B8E8]">
                                                        Sub-topik berikutnya pada silabus angkatan Anda siap diakses sesuai jadwal Kalender Diklat.
                                                    </p>
                                                </div>
                                            </div>
                                        @else
                                            <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#0B1A2E] p-4 text-xs text-[#0B1C30] dark:text-[#D6E3FC]">
                                                @if ($lqa?->grading_status === \App\Enums\GradingStatus::PendingReview)
                                                    Jawaban esai Anda sedang menunggu penilaian dari Dosen Pengampu.
                                                @else
                                                    Batas maksimal percobaan ({{ $quiz->max_attempts }} kali) telah tercapai.
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        <form
                                            wire:submit.prevent="submitQuiz"
                                            wire:key="quiz-cbt-form-{{ $quiz->id }}-{{ $attemptsUsed }}"
                                            x-data="{
                                                flagged: {},
                                                answered: {},
                                                showConfirmModal: false,
                                                toggleFlag(id) {
                                                    this.flagged[id] = !this.flagged[id];
                                                },
                                                refreshAnswered() {
                                                    const map = {};
                                                    this.$el.querySelectorAll('[data-quiz-q]').forEach((el) => {
                                                        const qId = el.getAttribute('data-quiz-q');
                                                        const checkedRadio = el.querySelector('input[type=radio]:checked');
                                                        const textarea = el.querySelector('textarea');
                                                        map[qId] = Boolean(checkedRadio) || Boolean(textarea && textarea.value.trim().length > 0);
                                                    });
                                                    this.answered = map;
                                                },
                                                answeredCount() {
                                                    return Object.values(this.answered).filter(Boolean).length;
                                                },
                                                flaggedCount() {
                                                    return Object.values(this.flagged).filter(Boolean).length;
                                                },
                                                scrollToQ(num) {
                                                    const target = document.getElementById('quiz-q-' + num);
                                                    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                                }
                                            }"
                                            x-init="refreshAnswered()"
                                            @change="refreshAnswered()"
                                            @input="refreshAnswered()"
                                            class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start"
                                        >
                                            <div class="xl:col-span-8 space-y-4">
                                                @php $quizQuestions = $this->getQuizQuestions($quiz); @endphp
                                                @foreach ($quizQuestions as $qIdx => $question)
                                                    <div
                                                        id="quiz-q-{{ $qIdx + 1 }}"
                                                        data-quiz-q="{{ $question->id }}"
                                                        class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-5 shadow-sm space-y-3"
                                                    >
                                                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-[#E5EEFF] dark:border-[#1E3555]">
                                                            <div class="text-xs font-bold text-[#001026] dark:text-white">
                                                                Pertanyaan {{ $qIdx + 1 }}: {{ $question->prompt }}
                                                            </div>
                                                            <button
                                                                type="button"
                                                                @click="toggleFlag({{ $question->id }})"
                                                                :class="flagged[{{ $question->id }}] ? 'bg-[#EEC14B] text-[#251A00]' : 'bg-[#EFF4FF] dark:bg-[#071426] text-[#44474E] dark:text-[#94B8E8]'"
                                                                class="px-2 py-0.5 rounded text-[10px] font-bold transition-colors cursor-pointer shrink-0"
                                                            >
                                                                <span x-text="flagged[{{ $question->id }}] ? 'Ragu' : 'Tandai Ragu'"></span>
                                                            </button>
                                                        </div>

                                                        @if ($question->question_type === \App\Enums\QuestionType::MultipleChoice)
                                                            <div class="space-y-2 mt-1">
                                                                @php $questionOptions = $this->getQuestionOptions($question, $quiz); @endphp
                                                                @foreach ($questionOptions as $optKey => $optVal)
                                                                    <label class="flex items-start gap-2.5 p-2.5 rounded-lg border border-[#E5EEFF] dark:border-[#1E3555] bg-[#F8F9FF] dark:bg-[#071426] hover:bg-[#EFF4FF] dark:hover:bg-[#0E223D] cursor-pointer text-xs transition-colors">
                                                                        <input
                                                                            type="radio"
                                                                            name="quiz_mc_{{ $question->id }}"
                                                                            value="{{ $optKey }}"
                                                                            wire:model="quizMcAnswers.{{ $question->id }}"
                                                                            class="mt-0.5 text-[#0B2545] focus:ring-[#395F95]"
                                                                        />
                                                                        <span class="font-bold text-[#001026] dark:text-[#FFC665]">{{ $optKey }}.</span>
                                                                        <span class="text-[#0B1C30] dark:text-[#D6E3FC]">{{ $optVal }}</span>
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                            @error('quizMcAnswers.' . $question->id)
                                                                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</div>
                                                            @enderror
                                                        @else
                                                            <textarea
                                                                wire:model="quizEssayAnswers.{{ $question->id }}"
                                                                rows="2"
                                                                placeholder="Tuliskan jawaban penjelasan Anda..."
                                                                class="w-full text-xs rounded-lg border border-[#C4C6CF] dark:border-[#1E3555] bg-[#EFF4FF] dark:bg-[#071426] text-[#0B1C30] dark:text-[#D6E3FC] p-3 focus:ring-[#395F95]"
                                                            ></textarea>
                                                            @error('quizEssayAnswers.' . $question->id)
                                                                <div class="text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</div>
                                                            @enderror
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>

                                            {{-- Quiz Sticky Navigator --}}
                                            <div class="xl:col-span-4 space-y-4 xl:sticky xl:top-20">
                                                <div class="rounded-xl border border-[#DCE9FF] dark:border-[#1E3555] bg-white dark:bg-[#0B1A2E] p-4 shadow-sm space-y-4">
                                                    <div class="flex items-center justify-between">
                                                        <h4 class="font-display text-sm font-bold text-[#001026] dark:text-white">
                                                            Navigasi Soal Kuis
                                                        </h4>
                                                        <span class="text-[11px] font-mono font-semibold text-[#44474E] dark:text-[#94B8E8] tabular-nums">
                                                            {{ $quizQuestionCount }} Butir
                                                        </span>
                                                    </div>

                                                    <div class="grid grid-cols-5 gap-1.5 p-2 rounded-lg bg-[#EFF4FF] dark:bg-[#071426] max-h-52 overflow-y-auto tabular-nums">
                                                        @foreach ($quizQuestions as $qIdx => $question)
                                                            <button
                                                                type="button"
                                                                @click="scrollToQ({{ $qIdx + 1 }})"
                                                                :class="flagged[{{ $question->id }}]
                                                                    ? 'bg-[#EEC14B] text-[#251A00] font-bold'
                                                                    : (answered[{{ $question->id }}]
                                                                        ? 'bg-[#395F95] text-white font-bold'
                                                                        : 'bg-[#DCE9FF] dark:bg-[#132032] text-[#44474E] dark:text-[#94B8E8]')"
                                                                class="h-8 rounded text-xs transition-colors cursor-pointer"
                                                            >
                                                                {{ $qIdx + 1 }}
                                                            </button>
                                                        @endforeach
                                                    </div>

                                                    <button
                                                        type="button"
                                                        @click="refreshAnswered(); showConfirmModal = true"
                                                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white bg-[#0B2545] hover:bg-[#001026] dark:bg-[#FFC665] dark:text-[#432C00] dark:hover:bg-[#FABC4D] transition-colors shadow cursor-pointer"
                                                    >
                                                        Kirim Jawaban Kuis
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Screen 5: Quiz Confirmation Modal Inside Form --}}
                                            <div
                                                x-show="showConfirmModal"
                                                x-cloak
                                                @keydown.escape.window="showConfirmModal = false"
                                                class="fixed inset-0 z-50 flex items-center justify-center bg-[#001026]/75 backdrop-blur-sm p-4"
                                            >
                                                <div class="bg-white dark:bg-[#0B1A2E] border border-[#DCE9FF] dark:border-[#1E3555] rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
                                                    <div class="bg-[#0B2545] dark:bg-[#030C18] text-white px-5 py-4 flex items-center justify-between">
                                                        <div>
                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#FFC665]">Konfirmasi Kuis CBT</span>
                                                            <h3 class="font-display text-base font-bold">Kirim Jawaban Kuis?</h3>
                                                        </div>
                                                        <button type="button" @click="showConfirmModal = false" class="text-white/70 hover:text-white cursor-pointer">&times;</button>
                                                    </div>
                                                    <div class="p-5 space-y-4">
                                                        <p class="text-xs text-[#44474E] dark:text-[#94B8E8] leading-relaxed">
                                                            Periksa ringkasan jawaban Anda sebelum mengirim. Percobaan ini akan dihitung pada batas percobaan kuis.
                                                        </p>
                                                        <div class="grid grid-cols-3 gap-2 text-center tabular-nums">
                                                            <div class="p-2.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426]">
                                                                <div class="text-base font-bold text-[#001026] dark:text-white">{{ $quizQuestionCount }}</div>
                                                                <div class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">Total Soal</div>
                                                            </div>
                                                            <div class="p-2.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426]">
                                                                <div class="text-base font-bold text-[#395F95] dark:text-[#94B8E8]" x-text="answeredCount()">0</div>
                                                                <div class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">Terjawab</div>
                                                            </div>
                                                            <div class="p-2.5 rounded-lg bg-[#EFF4FF] dark:bg-[#071426]">
                                                                <div class="text-base font-bold text-[#AE860D] dark:text-[#FFC665]" x-text="flaggedCount()">0</div>
                                                                <div class="text-[10px] text-[#44474E] dark:text-[#94B8E8]">Ragu-Ragu</div>
                                                            </div>
                                                        </div>
                                                        <div class="flex items-center justify-end gap-2 pt-2">
                                                            <button
                                                                type="button"
                                                                @click="showConfirmModal = false"
                                                                class="px-4 py-2 rounded-lg text-xs font-bold bg-[#E5EEFF] text-[#001026] dark:bg-[#132032] dark:text-[#D6E3FC] cursor-pointer"
                                                            >
                                                                Periksa Kembali
                                                            </button>
                                                            <button
                                                                type="submit"
                                                                @click="showConfirmModal = false"
                                                                class="px-4 py-2 rounded-lg text-xs font-bold bg-[#0B2545] hover:bg-[#001026] text-white dark:bg-[#FFC665] dark:text-[#432C00] cursor-pointer"
                                                            >
                                                                Ya, Kumpulkan Sekarang
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    @endif
                                </section>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
