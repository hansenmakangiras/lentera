<x-filament-widgets::widget>
    @php $announcements = $announcements ?? $this->announcements; @endphp
    @if ($announcements->isNotEmpty())
        <div class="space-y-3">
            @foreach ($announcements as $announcement)
                @php
                    $isUrgent = $announcement->priority->value === 'mendesak';
                    $isImportant = $announcement->priority->value === 'penting';
                    $bgClass = $isUrgent
                        ? 'bg-red-500/10 border-red-500/30 text-red-700 dark:text-red-400'
                        : ($isImportant
                            ? 'bg-amber-500/10 border-amber-500/30 text-amber-800 dark:text-amber-300'
                            : 'bg-primary-500/10 border-primary-500/30 text-primary-800 dark:text-primary-300');
                    $badgeClass = $isUrgent
                        ? 'bg-red-600 text-white'
                        : ($isImportant ? 'bg-amber-500 text-slate-900 font-semibold' : 'bg-primary-700 text-white');
                @endphp
                <div class="rounded-xl border p-4 sm:p-5 transition-all shadow-sm {{ $bgClass }}">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-current/15 pb-2.5 mb-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider {{ $badgeClass }}">
                                <x-heroicon-m-megaphone class="w-3.5 h-3.5 inline-block" />
                                {{ $announcement->priority->getLabel() }}
                            </span>
                            <span class="text-xs font-medium opacity-80">
                                Angkatan: {{ $announcement->cohort->name }}
                            </span>
                        </div>
                        <span class="text-xs opacity-75">
                            {{ $announcement->published_at->translatedFormat('d F Y') }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold mb-2 tracking-tight text-slate-900 dark:text-white">
                        {{ $announcement->title }}
                    </h3>
                    <div class="prose dark:prose-invert max-w-none text-sm text-slate-700 dark:text-slate-300">
                        {!! $announcement->content !!}
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-widgets::widget>
