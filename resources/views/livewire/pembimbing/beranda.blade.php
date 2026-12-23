<div class="w-full flex flex-col pb-2 pt-2">

    <section class="mt-2 px-2">
        <h1 class="text-[20px] font-extrabold text-slate-800 leading-tight">{{ $greeting }} <br> <span
                class="text-[#3525cd]">{{ $user->name }}</span></h1>
        <p class="text-[12px] font-medium text-slate-500 mt-1">
            {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM YYYY') }}
        </p>
    </section>

    @if ($announcements && $announcements->count() > 0)
        <section class="mt-5 px-2 flex flex-col gap-4">
            @foreach ($announcements as $index => $announcement)
                <div
                    class="relative overflow-hidden rounded-[1rem] bg-gradient-to-br from-[#4f46e5] to-[#3525cd] p-4 shadow-sm">
                    <div class="absolute -right-6 -bottom-6 opacity-10 pointer-events-none">
                        <span class="material-symbols-outlined text-[100px]">info</span>
                    </div>

                    <div class="relative z-10 flex items-start gap-3">
                        <div class="bg-white/20 p-2 rounded-lg shrink-0">
                            <span class="material-symbols-outlined text-white text-[20px]"
                                style="font-variation-settings: 'FILL' 1;">
                                {{ $announcement->target_audience === 'Umum' ? 'public' : 'campaign' }}
                            </span>
                        </div>
                        <div class="flex-1">
                            <div class="flex justify-between items-start">
                                <h3 class="text-[14px] font-extrabold text-white mb-1">{{ $announcement->title }}</h3>
                            </div>
                            <div
                                class="text-[12px] font-medium text-indigo-100 opacity-90 leading-relaxed [&>p]:mb-1 [&>p:last-child]:mb-0 [&>strong]:font-extrabold">
                                {!! $announcement->content !!}
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    <section class="grid grid-cols-2 gap-3 mt-5 px-2">
        <a href="{{ route('pembimbing.siswa') }}" wire:navigate
            class="col-span-1 bg-[#f5f2ff] hover:bg-indigo-100 transition-colors rounded-[1rem] p-4 flex flex-col justify-between h-[130px] shadow-sm border border-indigo-50 active:scale-95">
            <span class="material-symbols-outlined text-[#3525cd] text-[28px]"
                style="font-variation-settings: 'FILL' 1;">groups</span>
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Siswa Bimbingan</p>
                <p class="text-[32px] font-extrabold text-[#3525cd] leading-none mt-1">{{ $totalSiswa }}</p>
            </div>
        </a>

        <a href="{{ route('pembimbing.data') }}" wire:navigate
            class="col-span-1 bg-amber-50 hover:bg-amber-100 transition-colors rounded-[1rem] p-4 flex flex-col justify-between h-[130px] shadow-sm border border-amber-100 active:scale-95">
            <span class="material-symbols-outlined text-amber-500 text-[28px]"
                style="font-variation-settings: 'FILL' 1;">fact_check</span>
            <div>
                <p class="text-[10px] font-bold text-amber-600 uppercase tracking-widest">Butuh Validasi</p>
                <p class="text-[32px] font-extrabold text-amber-600 leading-none mt-1">{{ $jurnalMenunggu }}</p>
            </div>
        </a>
    </section>

    <section class="mt-6 px-2" x-data="{
        openAbsen: {{ $belumAbsenCount > 0 ? 'true' : 'false' }},
        openDudika: {{ $dudikaPendingCount > 0 ? 'true' : 'false' }},
        openSiswa: {{ $studentPendingCount > 0 ? 'true' : 'false' }}
    }">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-[16px] font-extrabold text-slate-800">Aktivitas & Kelengkapan Data</h3>
        </div>

        @if ($isTeacherComplete)
            <div
                class="flex items-center justify-between p-4 bg-white border border-slate-200 rounded-[1rem] shadow-sm mb-3">
                <div class="flex items-center gap-3">
                    <div
                        class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]"
                            style="font-variation-settings: 'FILL' 1;">check_circle</span>
                    </div>
                    <div>
                        <p class="text-[13px] font-extrabold text-slate-800 leading-tight">Profil Guru Pembimbing</p>
                        <p class="text-[11px] font-bold text-emerald-600 mt-0.5">Lengkap & Aktif</p>
                    </div>
                </div>
            </div>
        @else
            <a href="{{ route('pembimbing.profil') }}" wire:navigate
                class="flex items-center justify-between p-4 bg-red-50 hover:bg-red-100 transition-colors border border-red-200 rounded-[1rem] shadow-sm mb-3 group active:scale-95">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]"
                            style="font-variation-settings: 'FILL' 1;">error</span>
                    </div>
                    <div>
                        <p class="text-[13px] font-extrabold text-red-800 leading-tight">Profil Belum Lengkap</p>
                        <p class="text-[11px] font-bold text-red-600 mt-0.5">Lengkapi TTD & Mapel (Klik di sini)</p>
                    </div>
                </div>
                <span
                    class="material-symbols-outlined text-red-400 group-hover:text-red-600 transition-colors">chevron_right</span>
            </a>
        @endif

        {{-- Absensi hanya tampil jika ada siswa yang hari ini masih dalam periode PKL --}}
        @if ($attendanceList->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-[1rem] overflow-hidden shadow-sm mb-3 transition-all">
            <button @click="openAbsen = !openAbsen"
                class="w-full px-4 py-3 bg-slate-50 hover:bg-slate-100 transition-colors flex justify-between items-center outline-none">
                <div class="flex items-center gap-2">
                    <span class="text-[13px] font-extrabold text-slate-800">Absensi Hari Ini</span>
                    @if ($belumAbsenCount > 0)
                        <span
                            class="text-[9px] font-bold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">{{ $belumAbsenCount }}
                            Belum Absen</span>
                    @else
                        <span
                            class="text-[9px] font-bold bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">Lengkap</span>
                    @endif
                </div>
                <span class="material-symbols-outlined text-slate-400 transition-transform duration-300"
                    :class="openAbsen ? 'rotate-180' : ''">expand_more</span>
            </button>

            <div x-show="openAbsen" x-collapse>
                <div class="divide-y divide-slate-100">
                    @forelse($attendanceList as $absen)
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50 transition-colors">
                            <div class="flex items-center gap-3">
                                @if ($absen['status'] === 'Belum Absen')
                                    <span
                                        class="material-symbols-outlined text-amber-500 text-[20px]">pending_actions</span>
                                @elseif(in_array(strtolower($absen['status']), ['hadir']))
                                    <span
                                        class="material-symbols-outlined text-emerald-500 text-[20px]">how_to_reg</span>
                                @else
                                    <span class="material-symbols-outlined text-blue-500 text-[20px]">event_note</span>
                                @endif
                                <span
                                    class="text-[13px] font-semibold text-slate-700 truncate max-w-[140px]">{{ $absen['name'] }}</span>
                            </div>

                            <div>
                                @if ($absen['status'] === 'Belum Absen')
                                    @if (!empty($absen['phone']))
                                        <a href="https://wa.me/{{ $absen['phone'] }}?text={{ $absen['wa_message'] }}"
                                            target="_blank"
                                            class="flex items-center gap-1 bg-[#25D366] hover:bg-[#20bd5a] text-white px-2.5 py-1.5 rounded-[0.5rem] transition-transform active:scale-95 shadow-sm shrink-0">
                                            <span class="material-symbols-outlined text-[14px]">chat</span>
                                            <span class="text-[10px] font-bold">Ingatkan</span>
                                        </a>
                                    @else
                                        <span class="text-[10px] font-medium text-slate-400 italic">No HP Kosong</span>
                                    @endif
                                @else
                                    @php
                                        // Mewarnai badge status absen secara otomatis
                                        $badgeColor = match (strtolower($absen['status'])) {
                                            'hadir' => 'bg-emerald-100 text-emerald-700',
                                            'sakit' => 'bg-red-100 text-red-700',
                                            'izin', 'ijin' => 'bg-amber-100 text-amber-700',
                                            'libur' => 'bg-blue-100 text-blue-700',
                                            default => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full {{ $badgeColor }}">
                                        {{ ucfirst($absen['status']) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="p-4 text-[12px] text-center text-slate-400">Belum ada siswa bimbingan aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-[1rem] overflow-hidden shadow-sm mb-3 transition-all">
            <button @click="openDudika = !openDudika"
                class="w-full px-4 py-3 bg-slate-50 hover:bg-slate-100 transition-colors flex justify-between items-center outline-none">
                <div class="flex items-center gap-2">
                    <span class="text-[13px] font-extrabold text-slate-800">Informasi DUDIKA</span>
                    @if ($dudikaPendingCount > 0)
                        <span
                            class="text-[9px] font-bold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">{{ $dudikaPendingCount }}
                            Belum Lengkap</span>
                    @else
                        <span
                            class="text-[9px] font-bold bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">Lengkap</span>
                    @endif
                </div>
                <span class="material-symbols-outlined text-slate-400 transition-transform duration-300"
                    :class="openDudika ? 'rotate-180' : ''">expand_more</span>
            </button>

            <div x-show="openDudika" x-collapse x-data="{ detail: null }">
                <p class="px-4 pt-2.5 text-[10px] font-semibold text-slate-400">Ketuk nama DUDIKA untuk melihat detailnya.</p>
                <div class="divide-y divide-slate-100">
                    @forelse($dudikaList as $dudika)
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50 transition-colors">
                            <button type="button" @click="detail = @js($dudika['detail'])"
                                class="flex items-center gap-3 text-left flex-1 min-w-0 active:scale-[0.98] transition-transform">
                                <span
                                    class="material-symbols-outlined {{ $dudika['is_complete'] ? 'text-emerald-500' : 'text-amber-500' }} text-[20px]">
                                    {{ $dudika['is_complete'] ? 'check_box' : 'indeterminate_check_box' }}
                                </span>
                                <span
                                    class="text-[13px] font-semibold text-slate-700 truncate max-w-[150px]">{{ $dudika['name'] }}</span>
                                <span class="material-symbols-outlined text-[16px] text-slate-300">chevron_right</span>
                            </button>

                            @if (!$dudika['is_complete'] && !empty($dudika['phone']))
                                <a href="https://wa.me/{{ $dudika['phone'] }}?text={{ $dudika['wa_message'] }}"
                                    target="_blank"
                                    class="flex items-center gap-1 bg-[#25D366] hover:bg-[#20bd5a] text-white px-2.5 py-1.5 rounded-[0.5rem] transition-transform active:scale-95 shadow-sm">
                                    <span class="material-symbols-outlined text-[14px]">chat</span>
                                    <span class="text-[10px] font-bold">WhatsApp</span>
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="p-4 text-[12px] text-center text-slate-400">Belum ada penempatan DUDIKA aktif.</p>
                    @endforelse
                </div>

                {{-- MODAL DETAIL DUDIKA --}}
                <template x-teleport="#app-canvas">
                    <div x-show="detail" x-cloak x-transition.opacity
                        class="absolute inset-0 z-[999] bg-black/50 flex items-end sm:items-center justify-center"
                        @click.self="detail = null" @keydown.escape.window="detail = null">
                        <template x-if="detail">
                            <div class="w-full max-h-[88%] bg-white rounded-t-[1.75rem] sm:rounded-[1.75rem] sm:mx-3 flex flex-col overflow-hidden shadow-2xl">
                                <div class="shrink-0 px-5 pt-4 pb-3 border-b border-slate-100 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Detail DUDIKA</p>
                                        <h3 class="text-[16px] font-extrabold text-slate-800 leading-tight" x-text="detail.name"></h3>
                                    </div>
                                    <button @click="detail = null"
                                        class="w-9 h-9 shrink-0 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center active:scale-90 transition-all">
                                        <span class="material-symbols-outlined text-[20px] text-slate-600">close</span>
                                    </button>
                                </div>

                                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4 space-y-3" style="-webkit-overflow-scrolling: touch;">
                                    {{-- Alamat --}}
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 shrink-0 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600">
                                            <span class="material-symbols-outlined text-[18px]">location_on</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-[11px] font-semibold text-slate-400">Alamat</p>
                                            <p class="text-[13px] font-bold leading-snug" :class="detail.address ? 'text-slate-800' : 'text-red-500'"
                                                x-text="detail.address || 'Belum diisi'"></p>
                                            <a x-show="detail.maps_url" :href="detail.maps_url" target="_blank"
                                                class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-[#3525cd]">
                                                <span class="material-symbols-outlined text-[14px]">map</span> Buka di Google Maps
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Pimpinan --}}
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 shrink-0 rounded-full bg-orange-50 flex items-center justify-center text-orange-600">
                                            <span class="material-symbols-outlined text-[18px]">badge</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-[11px] font-semibold text-slate-400">Pimpinan Instansi</p>
                                            <p class="text-[13px] font-bold" :class="detail.head_name ? 'text-slate-800' : 'text-red-500'"
                                                x-text="detail.head_name || 'Belum diisi'"></p>
                                            <p x-show="detail.head_nip" class="text-[11px] text-slate-500" x-text="'NIP: ' + detail.head_nip"></p>
                                        </div>
                                    </div>

                                    {{-- Pembimbing DUDIKA --}}
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600">
                                            <span class="material-symbols-outlined text-[18px]">supervisor_account</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-[11px] font-semibold text-slate-400">Pembimbing DUDIKA</p>
                                            <p class="text-[13px] font-bold" :class="detail.supervisor_name ? 'text-slate-800' : 'text-red-500'"
                                                x-text="detail.supervisor_name || 'Belum diisi'"></p>
                                            <p x-show="detail.supervisor_nip" class="text-[11px] text-slate-500" x-text="'NIP: ' + detail.supervisor_nip"></p>
                                            <p class="text-[11px] text-slate-500" x-text="'No. HP: ' + (detail.supervisor_phone || '-')"></p>
                                        </div>
                                    </div>

                                    {{-- Akun login --}}
                                    <div x-show="detail.email" class="flex items-start gap-3">
                                        <div class="w-9 h-9 shrink-0 rounded-full bg-sky-50 flex items-center justify-center text-sky-600">
                                            <span class="material-symbols-outlined text-[18px]">alternate_email</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-[11px] font-semibold text-slate-400">Akun Login DUDIKA</p>
                                            <p class="text-[13px] font-bold text-slate-800 break-all" x-text="detail.email"></p>
                                        </div>
                                    </div>

                                    {{-- Siswa bimbingan di DUDIKA ini --}}
                                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3">
                                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-2"
                                            x-text="'Siswa Bimbingan Anda di sini (' + detail.students.length + ')'"></p>
                                        <template x-for="(st, i) in detail.students" :key="i">
                                            <div class="flex items-start gap-2 py-1">
                                                <span class="material-symbols-outlined text-[16px] text-[#3525cd]">person</span>
                                                <div class="min-w-0">
                                                    <p class="text-[12px] font-bold text-slate-700" x-text="st.name"></p>
                                                    <p class="text-[10px] text-slate-500" x-text="st.field || 'Bidang keahlian belum diisi'"></p>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <div class="shrink-0 px-5 py-3 border-t border-slate-100 grid gap-2"
                                    :class="detail.wa_phone ? 'grid-cols-2' : 'grid-cols-1'">
                                    <a x-show="detail.wa_phone" :href="'https://wa.me/' + detail.wa_phone" target="_blank"
                                        class="h-11 bg-[#25D366] hover:bg-[#20bd5a] text-white text-[13px] font-bold rounded-[1rem] flex items-center justify-center gap-1.5 active:scale-95 transition-all">
                                        <span class="material-symbols-outlined text-[18px]">chat</span> WhatsApp
                                    </a>
                                    <button @click="detail = null"
                                        class="h-11 bg-[#3525cd] hover:bg-[#2c1eb3] text-white text-[13px] font-bold rounded-[1rem] active:scale-95 transition-all">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-[1rem] overflow-hidden shadow-sm transition-all">
            <button @click="openSiswa = !openSiswa"
                class="w-full px-4 py-3 bg-slate-50 hover:bg-slate-100 transition-colors flex justify-between items-center outline-none">
                <div class="flex items-center gap-2">
                    <span class="text-[13px] font-extrabold text-slate-800">Kelengkapan Siswa</span>
                    @if ($studentPendingCount > 0)
                        <span
                            class="text-[9px] font-bold bg-red-100 text-red-700 px-2 py-0.5 rounded-full">{{ $studentPendingCount }}
                            Belum Lengkap</span>
                    @else
                        <span
                            class="text-[9px] font-bold bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">Lengkap</span>
                    @endif
                </div>
                <span class="material-symbols-outlined text-slate-400 transition-transform duration-300"
                    :class="openSiswa ? 'rotate-180' : ''">expand_more</span>
            </button>

            <div x-show="openSiswa" x-collapse x-data="{ siswa: null }">
                <p class="px-4 pt-2.5 text-[10px] font-semibold text-slate-400">Ketuk nama siswa untuk melihat datanya.</p>
                <div class="divide-y divide-slate-100">
                    @forelse($studentList as $student)
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50 transition-colors">
                            <button type="button" @click="siswa = @js($student['detail'])"
                                class="flex items-center gap-3 text-left flex-1 min-w-0 active:scale-[0.98] transition-transform">
                                <span
                                    class="material-symbols-outlined {{ $student['is_complete'] ? 'text-emerald-500' : 'text-red-500' }} text-[20px]">
                                    {{ $student['is_complete'] ? 'verified_user' : 'warning' }}
                                </span>
                                <span
                                    class="text-[13px] font-semibold text-slate-700 truncate max-w-[150px]">{{ $student['name'] }}</span>
                                <span class="material-symbols-outlined text-[16px] text-slate-300">chevron_right</span>
                            </button>

                            @if (!$student['is_complete'] && !empty($student['phone']))
                                <a href="https://wa.me/{{ $student['phone'] }}?text={{ $student['wa_message'] }}"
                                    target="_blank"
                                    class="flex items-center gap-1 bg-[#25D366] hover:bg-[#20bd5a] text-white px-2.5 py-1.5 rounded-[0.5rem] transition-transform active:scale-95 shadow-sm shrink-0">
                                    <span class="material-symbols-outlined text-[14px]">chat</span>
                                    <span class="text-[10px] font-bold">Ingatkan</span>
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="p-4 text-[12px] text-center text-slate-400">Belum ada siswa bimbingan aktif.</p>
                    @endforelse
                </div>

                {{-- MODAL DATA SISWA --}}
                <template x-teleport="#app-canvas">
                    <div x-show="siswa" x-cloak x-transition.opacity
                        class="absolute inset-0 z-[999] bg-black/50 flex items-end sm:items-center justify-center"
                        @click.self="siswa = null" @keydown.escape.window="siswa = null">
                        <template x-if="siswa">
                            <div class="w-full max-h-[88%] bg-white rounded-t-[1.75rem] sm:rounded-[1.75rem] sm:mx-3 flex flex-col overflow-hidden shadow-2xl">
                                <div class="shrink-0 px-5 pt-4 pb-3 border-b border-slate-100 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Data Siswa</p>
                                        <h3 class="text-[16px] font-extrabold text-slate-800 leading-tight" x-text="siswa.name"></h3>
                                        <p class="text-[11px] font-bold text-[#3525cd] uppercase" x-text="siswa.class || 'Kelas belum diatur'"></p>
                                    </div>
                                    <button @click="siswa = null"
                                        class="w-9 h-9 shrink-0 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center active:scale-90 transition-all">
                                        <span class="material-symbols-outlined text-[20px] text-slate-600">close</span>
                                    </button>
                                </div>

                                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4 space-y-3" style="-webkit-overflow-scrolling: touch;">
                                    {{-- Ringkasan kelengkapan --}}
                                    <div x-show="siswa.missing.length"
                                        class="bg-red-50 border border-red-100 rounded-2xl p-3 text-red-600">
                                        <p class="text-[11px] font-extrabold mb-1" x-text="'Data belum lengkap (' + siswa.missing.length + '):'"></p>
                                        <p class="text-[11px] font-medium leading-snug" x-text="siswa.missing.join(', ')"></p>
                                    </div>
                                    <div x-show="!siswa.missing.length"
                                        class="bg-emerald-50 border border-emerald-100 rounded-2xl p-3 text-emerald-700 flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[18px]">verified_user</span>
                                        <p class="text-[12px] font-bold">Data siswa sudah lengkap</p>
                                    </div>

                                    <template x-for="sec in siswa.sections" :key="sec.title">
                                        <div class="border border-slate-200 rounded-2xl overflow-hidden">
                                            <p class="px-3 py-2 bg-slate-50 text-[10px] font-extrabold text-slate-500 uppercase tracking-widest" x-text="sec.title"></p>
                                            <div class="divide-y divide-slate-100">
                                                <template x-for="row in sec.rows" :key="row.label">
                                                    <div class="px-3 py-2 flex items-start justify-between gap-3">
                                                        <p class="text-[11px] font-semibold text-slate-400 shrink-0" x-text="row.label"></p>
                                                        <p class="text-[12px] font-bold text-right leading-snug"
                                                            :class="row.value ? 'text-slate-800' : 'text-red-500'"
                                                            x-text="row.value || 'Belum diisi'"></p>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="shrink-0 px-5 py-3 border-t border-slate-100 grid gap-2"
                                    :class="siswa.wa_phone ? 'grid-cols-2' : 'grid-cols-1'">
                                    <a x-show="siswa.wa_phone" :href="'https://wa.me/' + siswa.wa_phone" target="_blank"
                                        class="h-11 bg-[#25D366] hover:bg-[#20bd5a] text-white text-[13px] font-bold rounded-[1rem] flex items-center justify-center gap-1.5 active:scale-95 transition-all">
                                        <span class="material-symbols-outlined text-[18px]">chat</span> WhatsApp
                                    </a>
                                    <button @click="siswa = null"
                                        class="h-11 bg-[#3525cd] hover:bg-[#2c1eb3] text-white text-[13px] font-bold rounded-[1rem] active:scale-95 transition-all">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

    </section>

    <div class="absolute bottom-[85px] right-4 z-[60]">
        <a href="{{ route('pembimbing.bot') }}" wire:navigate
            class="flex h-14 w-14 items-center justify-center rounded-full bg-[#3525cd] text-white shadow-[0_4px_15px_rgba(53,37,205,0.4)] active:scale-90 hover:bg-[#2c1eb3] transition-all border-[3px] border-white">
            <span class="material-symbols-outlined text-[26px]"
                style="font-variation-settings: 'FILL' 1;">smart_toy</span>
        </a>
    </div>
</div>
