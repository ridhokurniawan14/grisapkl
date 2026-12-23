<div class="w-full flex flex-col -mt-4 pb-0" wire:poll.3s>

    @if (session()->has('success'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)">
            <template x-teleport="body">
                <div x-show="show" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 -translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-300"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 -translate-y-4"
                    class="fixed top-20 left-1/2 -translate-x-1/2 w-[90%] max-w-[360px] z-[9999] bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl flex items-center justify-between shadow-xl">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                        <span class="text-[12px] font-bold">{{ session('success') }}</span>
                    </div>
                    <button @click="show = false"
                        class="text-emerald-500 hover:text-emerald-700 active:scale-95 transition-transform"><span
                            class="material-symbols-outlined text-[18px]">close</span></button>
                </div>
            </template>
        </div>
    @endif

    <div
        class="sticky top-[-16px] z-30 bg-slate-100/95 backdrop-blur-md -mx-4 px-4 pb-3 pt-4 border-b border-slate-200/60 shadow-sm">

        <div class="flex items-center gap-3 mb-3">
            <h2 class="text-[20px] font-extrabold text-slate-800 leading-tight">Siswa Bimbingan</h2>
            <div
                class="bg-[#e2dfff] text-[#3525cd] px-2.5 py-0.5 rounded-full text-[11px] font-extrabold shadow-sm border border-white flex items-center justify-center">
                {{ $totalSiswa }} Siswa
            </div>
        </div>

        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <span class="material-symbols-outlined text-slate-400 text-[20px]">search</span>
            </div>
            <input wire:model.live.debounce.500ms="search" type="text"
                class="w-full pl-11 pr-11 py-3 bg-white border border-slate-200 rounded-2xl text-[14px] font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#3525cd]/20 focus:border-[#3525cd] transition-all shadow-sm"
                placeholder="Cari nama siswa...">

            @if ($search)
                <button wire:click="$set('search', '')"
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Ringkasan & filter Presentasi PKL --}}
    <div class="mt-4 bg-white border border-slate-200 rounded-2xl p-3 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-rose-600">slideshow</span>
                <span class="text-[12px] font-extrabold text-slate-700">Presentasi PKL</span>
            </div>
            <span class="text-[11px] font-bold text-slate-500">{{ $totalPresentasi }} / {{ $totalSiswa }} sudah upload</span>
        </div>
        <div class="grid grid-cols-3 gap-1.5">
            @foreach (['semua' => 'Semua', 'sudah' => 'Sudah Upload', 'belum' => 'Belum Upload'] as $key => $label)
                <button wire:click="$set('filterPresentasi', '{{ $key }}')"
                    class="py-1.5 rounded-xl text-[11px] font-bold transition-all {{ $filterPresentasi === $key ? 'bg-[#3525cd] text-white' : 'bg-slate-50 text-slate-600 border border-slate-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div
        class="mt-3 flex gap-2 overflow-x-auto -mx-4 px-4 pb-2 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
        <button wire:click="$set('filterDudika', 'Semua Instansi')"
            class="shrink-0 px-4 py-2 rounded-full text-[12px] font-bold transition-all shadow-sm {{ $filterDudika === 'Semua Instansi' ? 'bg-[#3525cd] text-white border border-[#3525cd]' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            Semua Instansi
        </button>

        @foreach ($dudikaList as $dudika)
            <button wire:click="$set('filterDudika', '{{ $dudika }}')"
                class="shrink-0 px-4 py-2 rounded-full text-[12px] font-bold transition-all shadow-sm {{ $filterDudika === $dudika ? 'bg-[#3525cd] text-white border border-[#3525cd]' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                {{ $dudika }}
            </button>
        @endforeach
    </div>

    <div class="mt-2 flex flex-col gap-3 pb-4">
        @forelse($siswaList as $siswa)
            <div x-data="{ open: false }" wire:key="siswa-{{ $siswa['id'] }}"
                class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm transition-all duration-300">

                <button @click="open = !open"
                    class="w-full p-4 flex items-center justify-between text-left focus:outline-none hover:bg-slate-50 transition-colors">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-12 h-12 rounded-[1rem] bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0 overflow-hidden shadow-inner">
                            @if ($siswa['avatar'])
                                <img src="{{ $siswa['avatar'] }}" class="w-full h-full object-cover">
                            @else
                                <span
                                    class="text-[#3525cd] font-extrabold text-[16px]">{{ strtoupper(substr($siswa['name'], 0, 1)) }}</span>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-[15px] font-extrabold text-slate-800 leading-tight">{{ $siswa['name'] }}
                            </h3>
                            <p class="text-[11px] font-medium text-slate-500 mt-0.5 truncate max-w-[180px]">
                                {{ $siswa['dudika_name'] }}
                                @if ($siswa['pkl_field'])
                                    • {{ $siswa['pkl_field'] }}
                                @else
                                    • <span class="text-red-500 italic font-bold">Bidang keahlian belum diisi</span>
                                @endif
                            </p>
                            @if ($siswa['presentation_url'])
                                <span class="inline-flex items-center gap-0.5 mt-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-600 border border-emerald-100">
                                    <span class="material-symbols-outlined text-[12px]">check_circle</span> Presentasi Sudah Upload
                                    @if ($siswa['presentation_uploaded_at'])
                                        <span class="font-bold text-emerald-500">• {{ $siswa['presentation_uploaded_at'] }}</span>
                                    @endif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-0.5 mt-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-red-50 text-red-500 border border-red-100">
                                    <span class="material-symbols-outlined text-[12px]">schedule</span> Presentasi Belum Upload
                                </span>
                            @endif
                        </div>
                    </div>

                    <div
                        class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center shrink-0 border border-slate-100">
                        <span class="material-symbols-outlined text-slate-400 transition-transform duration-300"
                            :class="open ? 'rotate-180' : ''">expand_more</span>
                    </div>
                </button>

                <div x-show="open" x-collapse>
                    <div class="p-4 pt-0 border-t border-slate-50 mt-2">

                        {{-- Blok Grid Lama (Persentase & Log) --}}
                        <div class="grid grid-cols-2 gap-3 mb-4 mt-4">
                            <div
                                class="bg-[#f5f2ff] rounded-xl p-3 border border-indigo-50 flex flex-col justify-center">
                                <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-widest mb-1.5">
                                    Kehadiran</p>
                                <div class="flex items-center gap-1.5">
                                    <span
                                        class="w-2 h-2 rounded-full {{ $siswa['attendance_percent'] >= 80 ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                    <span
                                        class="text-[14px] font-bold text-slate-800">{{ $siswa['attendance_percent'] }}%
                                        Hadir</span>
                                </div>
                            </div>

                            <div
                                class="bg-slate-50 rounded-xl p-3 border border-slate-100 flex flex-col justify-center">
                                <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-widest mb-1.5">
                                    Status Jurnal</p>
                                <div class="text-[14px] font-bold text-slate-800">
                                    {{ $siswa['log_count'] }} / {{ $siswa['log_total'] }} Logs
                                </div>
                            </div>
                        </div>

                        {{-- ── MANTRA SAKTI: GRID REKAPAN BARU ──────────────── --}}
                        <div class="mb-4 pt-1 pb-4 border-b border-slate-100">
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-2 pl-1">
                                Total Kehadiran Siswa</p>
                            <div class="grid grid-cols-5 gap-1.5">
                                <div
                                    class="bg-white border border-emerald-100 rounded-xl py-1.5 flex flex-col items-center justify-center shadow-sm">
                                    <span class="text-[9px] font-bold text-slate-400 mb-0.5">Hadir</span>
                                    <span
                                        class="text-[14px] font-extrabold text-emerald-600 leading-none">{{ $siswa['recap']['H'] }}</span>
                                </div>
                                <div
                                    class="bg-white border border-amber-100 rounded-xl py-1.5 flex flex-col items-center justify-center shadow-sm">
                                    <span class="text-[9px] font-bold text-slate-400 mb-0.5">Izin</span>
                                    <span
                                        class="text-[14px] font-extrabold text-amber-500 leading-none">{{ $siswa['recap']['I'] }}</span>
                                </div>
                                <div
                                    class="bg-white border border-red-100 rounded-xl py-1.5 flex flex-col items-center justify-center shadow-sm">
                                    <span class="text-[9px] font-bold text-slate-400 mb-0.5">Sakit</span>
                                    <span
                                        class="text-[14px] font-extrabold text-red-500 leading-none">{{ $siswa['recap']['S'] }}</span>
                                </div>
                                <div
                                    class="bg-white border border-blue-100 rounded-xl py-1.5 flex flex-col items-center justify-center shadow-sm">
                                    <span class="text-[9px] font-bold text-slate-400 mb-0.5">Libur</span>
                                    <span
                                        class="text-[14px] font-extrabold text-blue-500 leading-none">{{ $siswa['recap']['L'] }}</span>
                                </div>
                                <div
                                    class="bg-white border border-slate-200 rounded-xl py-1.5 flex flex-col items-center justify-center shadow-sm">
                                    <span class="text-[9px] font-bold text-slate-400 mb-0.5">Alpha</span>
                                    <span
                                        class="text-[14px] font-extrabold text-slate-700 leading-none">{{ $siswa['recap']['A'] }}</span>
                                </div>
                            </div>
                        </div>
                        {{-- ─────────────────────────────────────────────────── --}}

                        {{-- File Presentasi PKL --}}
                        <div class="mb-4 pb-4 border-b border-slate-100">
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-2 pl-1">
                                File Presentasi PKL</p>
                            @if ($siswa['presentation_url'])
                                <a href="{{ $siswa['presentation_url'] }}" target="_blank"
                                    class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 hover:bg-slate-100 active:scale-[0.98] transition-all">
                                    <span class="material-symbols-outlined text-[22px] text-red-500">picture_as_pdf</span>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[12px] font-bold text-slate-700 truncate">
                                            {{ $siswa['presentation_name'] ?? 'presentasi.pdf' }}</p>
                                        <p class="text-[11px] font-semibold text-emerald-600 flex items-center gap-1 mt-0.5">
                                            <span class="material-symbols-outlined text-[13px]">event_available</span>
                                            Diupload {{ $siswa['presentation_uploaded_at'] ?? '-' }}
                                        </p>
                                    </div>
                                    <span class="text-[11px] font-bold text-[#3525cd] flex items-center gap-0.5">Lihat
                                        <span class="material-symbols-outlined text-[16px]">open_in_new</span></span>
                                </a>
                            @else
                                <div class="flex items-center gap-2 bg-red-50 border border-red-100 rounded-xl px-3 py-2.5 text-red-500">
                                    <span class="material-symbols-outlined text-[18px]">upload_file</span>
                                    <div>
                                        <span class="text-[12px] font-bold block">Siswa belum upload file presentasi</span>
                                        <span class="text-[10px] font-semibold text-red-400 block mt-0.5">
                                            {{ $presentationSchedule ? 'Jadwal upload: ' . $presentationSchedule : 'Jadwal upload belum dibuka admin' }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Nilai PKL dari DUDIKA --}}
                        <div class="mb-4 pb-4 border-b border-slate-100">
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-2 pl-1">
                                Nilai PKL</p>
                            @if ($siswa['is_assessed'])
                                <button wire:click="lihatNilai({{ $siswa['placement_id'] }})"
                                    wire:loading.attr="disabled" wire:target="lihatNilai({{ $siswa['placement_id'] }})"
                                    class="w-full h-[44px] bg-indigo-50 hover:bg-indigo-100 text-[#3525cd] text-[13px] font-bold rounded-[1rem] border border-indigo-100 flex items-center justify-center gap-2 active:scale-95 transition-all">
                                    <span class="material-symbols-outlined text-[18px]">grade</span> Lihat Nilai PKL
                                </button>
                            @else
                                <div class="flex items-center gap-2 bg-amber-50 border border-amber-100 rounded-xl px-3 py-2.5 text-amber-700">
                                    <span class="material-symbols-outlined text-[18px]">hourglass_empty</span>
                                    <span class="text-[12px] font-bold">Belum dinilai oleh DUDIKA</span>
                                </div>
                            @endif
                        </div>

                        <div class="mb-4 pb-4 border-b border-slate-100 flex flex-col gap-2">

                            @if (!$siswa['is_complete'])
                                <div
                                    class="w-full bg-red-50 text-red-600 text-[11px] font-medium p-3 rounded-[1rem] flex items-start gap-2 border border-red-100">
                                    <span class="material-symbols-outlined text-[16px] shrink-0 mt-0.5">warning</span>
                                    <div class="flex-1">
                                        <span class="font-extrabold block mb-1">Validasi Terkunci! Data laporan belum
                                            lengkap:</span>
                                        <ul class="list-disc pl-4 space-y-0.5">
                                            @foreach ($siswa['missing_fields'] as $missing)
                                                <li>{{ $missing }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @elseif(!$siswa['is_all_journals_approved'])
                                <div
                                    class="w-full bg-amber-50 text-amber-700 text-[11px] font-bold p-3 rounded-[1rem] flex items-start gap-2 border border-amber-100">
                                    <span
                                        class="material-symbols-outlined text-[16px] shrink-0 mt-0.5">pending_actions</span>
                                    <span>Validasi terkunci! Masih ada jurnal siswa yang berstatus Menunggu atau Revisi
                                        dari DUDIKA.</span>
                                </div>
                            @else
                                @if (!$siswa['is_validated'])
                                    <button wire:click="validasiLaporan({{ $siswa['placement_id'] }})"
                                        wire:loading.attr="disabled"
                                        class="w-full h-[46px] bg-emerald-500 hover:bg-emerald-600 text-white text-[13px] font-bold rounded-[1rem] shadow-sm flex items-center justify-center gap-2 active:scale-95 transition-all">
                                        <span class="material-symbols-outlined text-[18px]">check_circle</span> Validasi
                                        Laporan
                                    </button>
                                @else
                                    <div class="grid grid-cols-2 gap-2">
                                        <button wire:click="batalValidasi({{ $siswa['placement_id'] }})"
                                            wire:loading.attr="disabled"
                                            class="w-full h-[46px] bg-red-50 hover:bg-red-100 text-red-600 text-[12px] font-bold rounded-[1rem] border border-red-200 active:scale-95 transition-all flex items-center justify-center gap-1.5">
                                            <span class="material-symbols-outlined text-[18px]">cancel</span> Batal
                                            Validasi
                                        </button>

                                        @if ($siswa['is_laporan_stuck'])
                                            <button wire:click="generateLaporan({{ $siswa['placement_id'] }})"
                                                wire:loading.attr="disabled"
                                                class="w-full h-[46px] bg-red-500 hover:bg-red-600 text-white text-[12px] font-bold rounded-[1rem] shadow-sm active:scale-95 transition-all flex items-center justify-center gap-1.5">
                                                <span class="material-symbols-outlined text-[18px]">restart_alt</span>
                                                Gagal, Ulangi
                                            </button>
                                        @elseif ($siswa['file_laporan_path'] === 'processing')
                                            <button disabled
                                                class="w-full h-[46px] bg-slate-100 text-slate-500 text-[12px] font-bold rounded-[1rem] border border-slate-200 flex items-center justify-center gap-1.5 cursor-not-allowed">
                                                <span
                                                    class="material-symbols-outlined text-[18px] animate-spin">sync</span>
                                                Diproses...
                                            </button>
                                        @elseif($siswa['file_laporan_path'])
                                            <button wire:click="downloadLaporan({{ $siswa['placement_id'] }})"
                                                wire:loading.attr="disabled"
                                                class="w-full h-[46px] bg-blue-50 hover:bg-blue-100 text-blue-600 text-[12px] font-bold rounded-[1rem] border border-blue-200 active:scale-95 transition-all flex items-center justify-center gap-1.5">
                                                <span class="material-symbols-outlined text-[18px]">download</span>
                                                Download PDF
                                            </button>
                                        @else
                                            <button wire:click="generateLaporan({{ $siswa['placement_id'] }})"
                                                wire:loading.attr="disabled"
                                                class="w-full h-[46px] bg-amber-500 hover:bg-amber-600 text-white text-[12px] font-bold rounded-[1rem] shadow-sm active:scale-95 transition-all flex items-center justify-center gap-1.5">
                                                <span
                                                    class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                                                Generate PDF
                                            </button>
                                        @endif
                                    </div>

                                    @if ($siswa['file_laporan_path'] && $siswa['file_laporan_path'] !== 'processing')
                                        <button wire:click="generateLaporan({{ $siswa['placement_id'] }})"
                                            wire:loading.attr="disabled"
                                            class="w-full h-[40px] mt-2 bg-amber-50 hover:bg-amber-100 text-amber-600 text-[12px] font-bold rounded-[1rem] border border-amber-200 active:scale-95 transition-all flex items-center justify-center gap-1.5">
                                            <span class="material-symbols-outlined text-[16px]">sync</span> Generate
                                            Ulang PDF
                                        </button>
                                    @endif
                                @endif
                            @endif
                        </div>

                        @if ($siswa['phone'])
                            <a href="https://wa.me/{{ $siswa['phone'] }}" target="_blank"
                                class="w-full h-[46px] bg-[#3525cd] hover:bg-[#2c1eb3] text-white text-[13px] font-bold rounded-[1rem] shadow-sm flex items-center justify-center gap-2 active:scale-95 transition-all">
                                <span class="material-symbols-outlined text-[18px]">chat</span> Pesan via WhatsApp
                            </a>
                        @else
                            <div
                                class="w-full h-[46px] bg-slate-50 border border-slate-200 rounded-[1rem] flex items-center justify-center gap-2">
                                <span
                                    class="material-symbols-outlined text-slate-300 text-[18px]">phone_disabled</span>
                                <span class="text-[13px] font-medium text-slate-400">No. HP belum terdaftar</span>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center border border-slate-200 mt-4">
                <span class="material-symbols-outlined text-[48px] text-slate-300 mb-2">group_off</span>
                <p class="text-[14px] font-bold text-slate-700">Tidak ada siswa ditemukan</p>
                <p class="text-[12px] text-slate-500 mt-1">Coba ubah kata kunci atau filter instansi.</p>
            </div>
        @endforelse
    </div>

    {{-- ===================================================== --}}
    {{-- MODAL NILAI PKL                                        --}}
    {{-- ===================================================== --}}
    @teleport('#app-canvas')
        <div>
            @if ($nilai)
                <div class="absolute inset-0 z-[999] bg-black/50 flex items-end sm:items-center justify-center"
                    wire:click.self="tutupNilai">
                    <div class="w-full max-h-[88%] bg-white rounded-t-[1.75rem] sm:rounded-[1.75rem] sm:mx-3 flex flex-col overflow-hidden shadow-2xl">

                        {{-- Header --}}
                        <div class="shrink-0 px-5 pt-4 pb-3 border-b border-slate-100 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Nilai PKL</p>
                                <h3 class="text-[16px] font-extrabold text-slate-800 leading-tight truncate">{{ $nilai['student_name'] }}</h3>
                                <p class="text-[11px] font-medium text-slate-500 truncate">{{ $nilai['dudika_name'] }}</p>
                            </div>
                            <button wire:click="tutupNilai"
                                class="w-9 h-9 shrink-0 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center active:scale-90 transition-all">
                                <span class="material-symbols-outlined text-[20px] text-slate-600">close</span>
                            </button>
                        </div>

                        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4 space-y-3" style="-webkit-overflow-scrolling: touch;">
                            @if (!$nilai['has_assessment'])
                                <div class="text-center py-8">
                                    <span class="material-symbols-outlined text-[44px] text-slate-300">hourglass_empty</span>
                                    <p class="text-[13px] font-bold text-slate-600 mt-1">Belum dinilai oleh DUDIKA</p>
                                </div>
                            @else
                                @php
                                    $avg = $nilai['average'];
                                    $avgColor = $avg >= 85 ? 'text-emerald-600 bg-emerald-50 border-emerald-100'
                                        : ($avg >= 75 ? 'text-[#3525cd] bg-indigo-50 border-indigo-100'
                                        : 'text-amber-600 bg-amber-50 border-amber-100');
                                @endphp

                                {{-- Rata-rata keseluruhan --}}
                                <div class="rounded-2xl border p-4 flex items-center justify-between {{ $avgColor }}">
                                    <div>
                                        <p class="text-[11px] font-bold opacity-80">Rata-rata Nilai</p>
                                        <p class="text-[10px] font-medium opacity-70 mt-0.5">Dinilai {{ $nilai['assessed_at'] ?? '-' }}</p>
                                    </div>
                                    <p class="text-[32px] font-extrabold leading-none">{{ number_format($avg, 2) }}</p>
                                </div>

                                {{-- Per Tujuan Pembelajaran --}}
                                @foreach ($nilai['groups'] as $i => $g)
                                    <div x-data="{ open: false }" class="border border-slate-200 rounded-2xl overflow-hidden">
                                        <button @click="open = !open" class="w-full p-3 flex items-start gap-3 text-left hover:bg-slate-50">
                                            <span class="w-6 h-6 shrink-0 rounded-full bg-slate-100 text-slate-600 text-[11px] font-extrabold flex items-center justify-center">{{ $i + 1 }}</span>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-[12px] font-bold text-slate-800 leading-snug">{{ $g['tp_name'] }}</p>
                                                <p class="text-[10px] font-semibold text-slate-400 mt-0.5">{{ count($g['indicators']) }} indikator &bull; ketuk untuk rincian</p>
                                            </div>
                                            <div class="flex items-center gap-1 shrink-0">
                                                <span class="text-[15px] font-extrabold text-slate-800">{{ number_format($g['avg'], 2) }}</span>
                                                <span class="material-symbols-outlined text-[18px] text-slate-400 transition-transform" :class="open ? 'rotate-180' : ''">expand_more</span>
                                            </div>
                                        </button>
                                        <div x-show="open" x-collapse>
                                            <div class="bg-slate-50 border-t border-slate-100 divide-y divide-slate-100">
                                                @foreach ($g['indicators'] as $ind)
                                                    <div class="px-3 py-2 flex items-start justify-between gap-3">
                                                        <p class="text-[11px] font-medium text-slate-600 leading-snug">{{ $ind['name'] }}</p>
                                                        <span class="text-[12px] font-extrabold text-slate-800 shrink-0">{{ $ind['score'] }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                {{-- Catatan --}}
                                @if (!empty($nilai['assessment_notes']))
                                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3">
                                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-1">Catatan Penilaian</p>
                                        <p class="text-[12px] text-slate-700 leading-snug">{!! nl2br(e($nilai['assessment_notes'])) !!}</p>
                                    </div>
                                @endif
                                @if (!empty($nilai['attendance_notes']))
                                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3">
                                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-1">Catatan Kehadiran</p>
                                        <p class="text-[12px] text-slate-700 leading-snug">{!! nl2br(e($nilai['attendance_notes'])) !!}</p>
                                    </div>
                                @endif
                            @endif
                        </div>

                        <div class="shrink-0 px-5 py-3 border-t border-slate-100">
                            <button wire:click="tutupNilai"
                                class="w-full h-11 bg-[#3525cd] hover:bg-[#2c1eb3] text-white text-[13px] font-bold rounded-[1rem] active:scale-95 transition-all">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endteleport

</div>
