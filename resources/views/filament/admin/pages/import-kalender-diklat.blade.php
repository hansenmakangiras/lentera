<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Card Panduan & Download Template --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold text-[#0B2545] dark:text-gray-100 flex items-center gap-2">
                        <svg class="w-6 h-6 text-[#134074] dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        Petunjuk Impor Kalender Diklat Non-Revalidasi
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 max-w-3xl">
                        Sistem LMS LENTERA Poltekpel Barombong hanya mengelola <strong>31 Program Diklat Keterampilan Pelaut (DKP) Non-Revalidasi</strong>. Sesuai ketentuan, setiap baris program diklat yang mengandung kata <em>REVALIDASI / UPDATING / RENEWAL</em> akan <strong>otomatis dikecualikan</strong>. Sistem juga secara otomatis memvalidasi jadwal terhadap hari libur kalender WITA dan potensi bentrok fasilitas/instruktur.
                    </p>
                </div>
                <div class="flex-shrink-0">
                    <button
                        wire:click="downloadTemplate"
                        type="button"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-[#134074] hover:bg-[#0B2545] transition-colors shadow"
                    >
                        <svg class="w-5 h-5 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Unduh Template (.xlsx)
                    </button>
                </div>
            </div>
        </div>

        {{-- Upload Form --}}
        @if (! $this->activeBatch)
            <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 shadow-sm">
                <h4 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    Unggah Berkas Kalender Diklat (.xlsx)
                </h4>

                <form wire:submit.prevent="uploadAndStage" class="space-y-4">
                    <div class="border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-xl p-6 text-center hover:border-[#134074] transition-colors">
                        <input
                            type="file"
                            wire:model="spreadsheet"
                            id="spreadsheet"
                            accept=".xlsx,.xls"
                            class="hidden"
                        />
                        <label for="spreadsheet" class="cursor-pointer block">
                            <svg class="mx-auto h-12 w-12 text-[#134074] dark:text-blue-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                @if ($spreadsheet)
                                    File dipilih: <span class="font-bold text-[#134074] dark:text-blue-400">{{ $spreadsheet->getClientOriginalName() }}</span>
                                @else
                                    Klik di sini untuk memilih file Excel kalender diklat (.xlsx)
                                @endif
                            </span>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Ukuran maksimal berkas 10 MB</p>
                        </label>
                    </div>

                    @error('spreadsheet')
                        <div class="text-sm text-red-600 dark:text-red-400">{{ $message }}</div>
                    @enderror

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-[#0B2545] hover:bg-[#134074] transition-colors shadow disabled:opacity-50"
                        >
                            <span wire:loading.remove>Unggah & Pratinjau Staging</span>
                            <span wire:loading>Memproses Berkas...</span>
                        </button>
                    </div>
                </form>
            </div>
        @else
            {{-- Staging Preview Metrics --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Baris Terbaca</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-gray-100 mt-1">{{ $this->activeBatch->total_rows }}</div>
                </div>
                <div class="rounded-xl border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-950/30 p-4">
                    <div class="text-xs font-medium text-green-700 dark:text-green-300">Baris Valid DKP</div>
                    <div class="text-2xl font-bold text-green-800 dark:text-green-200 mt-1">{{ $this->activeBatch->valid_rows }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 p-4">
                    <div class="text-xs font-medium text-amber-700 dark:text-amber-300">Revalidasi Dikecualikan</div>
                    <div class="text-2xl font-bold text-amber-800 dark:text-amber-200 mt-1">{{ $this->activeBatch->filtered_revalidasi_rows }}</div>
                </div>
                <div class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/30 p-4">
                    <div class="text-xs font-medium text-rose-700 dark:text-rose-300">Bentrok Jadwal</div>
                    <div class="text-2xl font-bold text-rose-800 dark:text-rose-200 mt-1">{{ $this->activeBatch->conflict_rows }}</div>
                </div>
                <div class="rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/30 p-4">
                    <div class="text-xs font-medium text-red-700 dark:text-red-300">Format Salah / Error</div>
                    <div class="text-2xl font-bold text-red-800 dark:text-red-200 mt-1">{{ $this->activeBatch->error_rows }}</div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center justify-between gap-4 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 shadow-sm">
                <div>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Berkas:</span>
                    <span class="text-sm font-bold text-[#0B2545] dark:text-blue-300">{{ $this->activeBatch->original_filename }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        wire:click="cancelBatch"
                        class="px-4 py-2 rounded-lg text-sm font-semibold text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                    >
                        Batalkan Staging
                    </button>
                    <button
                        type="button"
                        wire:click="confirmBatch"
                        @if ($this->activeBatch->conflict_rows > 0 || $this->activeBatch->error_rows > 0)
                            wire:confirm="Peringatan: Terdapat baris bentrok atau error. Hanya baris valid yang akan disimpan. Lanjutkan?"
                        @endif
                        @disabled($this->activeBatch->valid_rows === 0)
                        class="px-5 py-2 rounded-lg text-sm font-semibold text-white bg-[#0B2545] hover:bg-[#134074] transition-colors shadow disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Konfirmasi &amp; Simpan Jadwal ke Kalender
                    </button>
                </div>
            </div>

            {{-- Staging Table --}}
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm">
                <table class="w-full text-left text-sm divide-y divide-gray-200 dark:divide-gray-800">
                    <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs font-semibold uppercase text-gray-600 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">Baris</th>
                            <th class="px-4 py-3">Kode Diklat</th>
                            <th class="px-4 py-3">Nama Angkatan / Gelombang</th>
                            <th class="px-4 py-3">Periode Pelatihan (WITA)</th>
                            <th class="px-4 py-3">Dosen Pengampu</th>
                            <th class="px-4 py-3">Fasilitas / Lab</th>
                            <th class="px-4 py-3">Status Staging</th>
                            <th class="px-4 py-3">Keterangan / Jadwal Terdistribusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-800 dark:text-gray-200">
                        @foreach ($this->activeBatch->rows as $row)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                <td class="px-4 py-3 font-mono text-xs">{{ $row->row_number }}</td>
                                <td class="px-4 py-3 font-bold text-[#134074] dark:text-blue-300">{{ $row->kode_diklat ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $row->nama_angkatan ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    {{ $row->tanggal_mulai ?? '-' }} s/d {{ $row->tanggal_selesai ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs">{{ $row->email_dosen ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $row->kode_fasilitas ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($row->status === 'valid')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">
                                            Valid DKP
                                        </span>
                                    @elseif ($row->status === 'filtered_revalidasi')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            Revalidasi Dikecualikan
                                        </span>
                                    @elseif ($row->status === 'conflict')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">
                                            Bentrok Jadwal
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">
                                            Format Error
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if (! empty($row->messages))
                                        <ul class="list-disc list-inside space-y-0.5 text-rose-600 dark:text-rose-400">
                                            @foreach ($row->messages as $msg)
                                                <li>{{ $msg }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    @if ($row->status === 'valid' && ! empty($row->schedules_payload))
                                        <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                            {{ count($row->schedules_payload) }} sesi sub-topik terdistribusi. Unlock pertama:
                                            <span class="font-semibold text-[#0B2545] dark:text-blue-300">
                                                {{ $row->schedules_payload[0]['unlock_at'] ?? '-' }} WITA
                                            </span>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
