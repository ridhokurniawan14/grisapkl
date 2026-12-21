<x-filament-widgets::widget>
    <style>
        .pr-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
        .pr-card{width:100%;text-align:left;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;background:#fff;cursor:pointer;transition:box-shadow .15s,transform .15s}
        .pr-card:hover{box-shadow:0 4px 12px rgba(0,0,0,.08);transform:translateY(-1px)}
        .dark .pr-card{background:#18181b;border-color:#3f3f46}
        .pr-head{display:flex;justify-content:space-between;align-items:baseline;gap:8px}
        .pr-name{font-weight:700;font-size:14px;color:#111827}
        .dark .pr-name{color:#f4f4f5}
        .pr-pct{font-weight:800;font-size:22px;line-height:1}
        .pr-sub{font-size:12px;color:#6b7280;margin-top:4px}
        .dark .pr-sub{color:#a1a1aa}
        .pr-bar{height:8px;border-radius:999px;background:#f3f4f6;margin-top:10px;overflow:hidden}
        .dark .pr-bar{background:#27272a}
        .pr-fill{height:100%;border-radius:999px;transition:width .4s}
        .pr-hint{font-size:11px;margin-top:8px;color:#9ca3af}
        .pr-scroll{max-height:60vh;overflow:auto}
        .pr-table{width:100%;border-collapse:collapse;font-size:13px}
        .pr-table th,.pr-table td{padding:8px 10px;border-bottom:1px solid #e5e7eb;text-align:left;vertical-align:top}
        .dark .pr-table th,.dark .pr-table td{border-color:#3f3f46}
        .pr-table th{font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;position:sticky;top:0;background:#fff}
        .dark .pr-table th{background:#18181b;color:#a1a1aa}
        .pr-muted{font-size:12px;color:#6b7280}
        .dark .pr-muted{color:#a1a1aa}
        .pr-empty{padding:24px;text-align:center;color:#16a34a;font-weight:600}
        .pr-tag{display:inline-block;margin-top:3px;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:600}
        .pr-tag-late{background:#fee2e2;color:#b91c1c}
        .dark .pr-tag-late{background:rgba(239,68,68,.15);color:#f87171}
        .pr-tag-run{background:#f3f4f6;color:#4b5563}
        .dark .pr-tag-run{background:#27272a;color:#a1a1aa}
    </style>
    <style>
        .pr-sched{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;font-size:13px}
        .pr-chip{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700}
        .pr-open{background:#dcfce7;color:#15803d}
        .pr-closed{background:#fee2e2;color:#b91c1c}
        .dark .pr-open{background:rgba(34,197,94,.15);color:#4ade80}
        .dark .pr-closed{background:rgba(239,68,68,.15);color:#f87171}
    </style>

    <x-filament::section
        heading="Progress Upload Presentasi PKL per Jurusan"
        description="Klik kartu jurusan untuk melihat siswa yang belum upload file presentasi."
    >
        <div class="pr-sched">
            <span class="pr-muted">Jadwal upload siswa:</span>
            <strong>{{ $scheduleText ?? 'Belum diatur' }}</strong>
            @if ($scheduleOpen)
                <span class="pr-chip pr-open">Sedang Dibuka</span>
            @else
                <span class="pr-chip pr-closed">Ditutup</span>
            @endif
            <a href="{{ \App\Filament\Resources\SchoolProfiles\SchoolProfileResource::getUrl('edit', ['record' => \App\Models\SchoolProfile::first()?->id ?? 1]) }}"
               class="pr-muted" style="text-decoration:underline">Atur jadwal (Profil Sekolah &rarr; Pengaturan PKL)</a>
        </div>

        <div class="pr-grid">
            @forelse ($summary as $m)
                @php
                    $color = $m['percent'] >= 100 ? '#16a34a' : ($m['percent'] >= 50 ? '#f59e0b' : '#ef4444');
                @endphp

                <button type="button"
                        class="pr-card"
                        wire:click="lihatBelumUpload({{ $m['id'] }})"
                        wire:loading.attr="disabled">
                    <div class="pr-head">
                        <span class="pr-name">{{ $m['name'] }}</span>
                        <span class="pr-pct" style="color: {{ $color }}">{{ $m['percent'] }}%</span>
                    </div>
                    <div class="pr-sub">{{ $m['done'] }} dari {{ $m['total'] }} siswa sudah upload</div>
                    <div class="pr-bar">
                        <div class="pr-fill" style="width: {{ $m['percent'] }}%; background: {{ $color }}"></div>
                    </div>
                    <div class="pr-hint">
                        @if ($m['pending'] > 0)
                            {{ $m['pending'] }} siswa belum upload &rarr; klik untuk lihat
                        @else
                            Semua siswa sudah upload
                        @endif
                    </div>
                </button>
            @empty
                <div class="pr-muted">Belum ada data penempatan PKL aktif.</div>
            @endforelse
        </div>
    </x-filament::section>

    <x-filament::modal id="modal-belum-upload-presentasi" width="5xl">
        <x-slot name="heading">
            Belum Upload Presentasi &mdash; {{ $selectedMajor?->name }}
        </x-slot>

        <x-slot name="description">
            {{ $belumUpload->count() }} siswa belum upload file presentasi.
        </x-slot>

        @if ($belumUpload->isEmpty())
            <div class="pr-empty">Semua siswa di jurusan ini sudah upload presentasi.</div>
        @else
            <div class="pr-scroll">
                <table class="pr-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>DUDIKA</th>
                            <th>Guru Pembimbing</th>
                            <th>No. HP Siswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($belumUpload as $i => $p)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <strong>{{ $p->student?->name ?? '-' }}</strong>
                                    <div class="pr-muted">NIS: {{ $p->student?->nis ?? '-' }}</div>
                                </td>
                                <td>{{ $p->student?->studentClass?->name ?? '-' }}</td>
                                <td>{{ $p->dudika?->name ?? '-' }}</td>
                                <td>{{ $p->teacher?->name ?? '-' }}</td>
                                <td>{{ $p->student?->phone ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button
                color="gray"
                x-on:click="$dispatch('close-modal', { id: 'modal-belum-upload-presentasi' })"
            >
                Tutup
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-widgets::widget>
