<x-filament-widgets::widget>
    <style>
        .pp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
        .pp-card{width:100%;text-align:left;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;background:#fff;cursor:pointer;transition:box-shadow .15s,transform .15s}
        .pp-card:hover{box-shadow:0 4px 12px rgba(0,0,0,.08);transform:translateY(-1px)}
        .dark .pp-card{background:#18181b;border-color:#3f3f46}
        .pp-head{display:flex;justify-content:space-between;align-items:baseline;gap:8px}
        .pp-name{font-weight:700;font-size:14px;color:#111827}
        .dark .pp-name{color:#f4f4f5}
        .pp-pct{font-weight:800;font-size:22px;line-height:1}
        .pp-sub{font-size:12px;color:#6b7280;margin-top:4px}
        .dark .pp-sub{color:#a1a1aa}
        .pp-bar{height:8px;border-radius:999px;background:#f3f4f6;margin-top:10px;overflow:hidden}
        .dark .pp-bar{background:#27272a}
        .pp-fill{height:100%;border-radius:999px;transition:width .4s}
        .pp-hint{font-size:11px;margin-top:8px;color:#9ca3af}
        .pp-scroll{max-height:60vh;overflow:auto}
        .pp-table{width:100%;border-collapse:collapse;font-size:13px}
        .pp-table th,.pp-table td{padding:8px 10px;border-bottom:1px solid #e5e7eb;text-align:left;vertical-align:top}
        .dark .pp-table th,.dark .pp-table td{border-color:#3f3f46}
        .pp-table th{font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;position:sticky;top:0;background:#fff}
        .dark .pp-table th{background:#18181b;color:#a1a1aa}
        .pp-muted{font-size:12px;color:#6b7280}
        .dark .pp-muted{color:#a1a1aa}
        .pp-empty{padding:24px;text-align:center;color:#16a34a;font-weight:600}
        .pp-tag{display:inline-block;margin-top:3px;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:600}
        .pp-tag-late{background:#fee2e2;color:#b91c1c}
        .dark .pp-tag-late{background:rgba(239,68,68,.15);color:#f87171}
        .pp-tag-run{background:#f3f4f6;color:#4b5563}
        .dark .pp-tag-run{background:#27272a;color:#a1a1aa}
    </style>

    <x-filament::section
        heading="Progress Penilaian PKL per Jurusan"
        description="Klik kartu jurusan untuk melihat siswa yang belum dinilai DUDIKA."
    >
        <div class="pp-grid">
            @forelse ($summary as $m)
                @php
                    $color = $m['percent'] >= 100 ? '#16a34a' : ($m['percent'] >= 50 ? '#f59e0b' : '#ef4444');
                @endphp

                <button type="button"
                        class="pp-card"
                        wire:click="lihatBelumDinilai({{ $m['id'] }})"
                        wire:loading.attr="disabled">
                    <div class="pp-head">
                        <span class="pp-name">{{ $m['name'] }}</span>
                        <span class="pp-pct" style="color: {{ $color }}">{{ $m['percent'] }}%</span>
                    </div>
                    <div class="pp-sub">{{ $m['done'] }} dari {{ $m['total'] }} siswa sudah dinilai</div>
                    <div class="pp-bar">
                        <div class="pp-fill" style="width: {{ $m['percent'] }}%; background: {{ $color }}"></div>
                    </div>
                    <div class="pp-hint">
                        @if ($m['pending'] > 0)
                            {{ $m['pending'] }} siswa belum dinilai &rarr; klik untuk lihat
                        @else
                            Semua siswa sudah dinilai
                        @endif
                    </div>
                </button>
            @empty
                <div class="pp-muted">Belum ada data penempatan PKL aktif.</div>
            @endforelse
        </div>
    </x-filament::section>

    <x-filament::modal id="modal-belum-dinilai" width="5xl">
        <x-slot name="heading">
            Belum Dinilai &mdash; {{ $selectedMajor?->name }}
        </x-slot>

        <x-slot name="description">
            {{ $belumDinilai->count() }} siswa belum dinilai oleh DUDIKA.
        </x-slot>

        @if ($belumDinilai->isEmpty())
            <div class="pp-empty">Semua siswa di jurusan ini sudah dinilai.</div>
        @else
            <div class="pp-scroll">
                <table class="pp-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Selesai PKL</th>
                            <th>DUDIKA</th>
                            <th>Pembimbing DUDIKA</th>
                            <th>Guru Pembimbing</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($belumDinilai as $i => $p)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $p->student?->name ?? '-' }}</strong>
                                    <div class="pp-muted">NIS: {{ $p->student?->nis ?? '-' }}</div>
                                </td>
                                <td>{{ $p->student?->studentClass?->name ?? '-' }}</td>
                                                                @php
                                    $end  = $p->end_date ? \Carbon\Carbon::parse($p->end_date)->startOfDay() : null;
                                    $sisa = $end ? (int) now()->startOfDay()->diffInDays($end, false) : null;
                                @endphp
                                <td style="white-space:nowrap">
                                    {{ $end?->translatedFormat('d M Y') ?? '-' }}
                                    @if ($end)
                                        <div>
                                            @if ($sisa < 0)
                                                <span class="pp-tag pp-tag-late">Selesai {{ abs($sisa) }} hari lalu</span>
                                            @elseif ($sisa === 0)
                                                <span class="pp-tag pp-tag-late">Selesai hari ini</span>
                                            @else
                                                <span class="pp-tag pp-tag-run">Masih PKL, sisa {{ $sisa }} hari</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $p->dudika?->name ?? '-' }}</td>
                                <td>
                                    {{ $p->dudika?->supervisor_name ?? '-' }}
                                    <div class="pp-muted">{{ $p->dudika?->supervisor_phone ?? '' }}</div>
                                </td>
                                <td>{{ $p->teacher?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-slot name="footerActions">
            @if ($selectedMajor && $belumDinilai->isNotEmpty())
                <x-filament::button
                    tag="a"
                    :href="route('cetak.belum-dinilai', $selectedMajor->id)"
                    icon="heroicon-o-arrow-down-tray"
                    color="danger"
                >
                    Download PDF
                </x-filament::button>
            @endif

            <x-filament::button
                color="gray"
                x-on:click="$dispatch('close-modal', { id: 'modal-belum-dinilai' })"
            >
                Tutup
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-widgets::widget>