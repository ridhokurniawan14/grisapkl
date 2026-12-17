<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Belum Dinilai - {{ $major->name }}</title>
    <style>
        @page { margin: 1.5cm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; }
        .title { text-align: center; font-weight: bold; font-size: 13pt; margin: 0; }
        .meta { text-align: center; font-size: 10pt; margin: 4px 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        th { background: #e5e7eb; font-size: 10pt; }
        td { font-size: 10pt; }
        .c { text-align: center; }
        .small { font-size: 9pt; color: #444; }
    </style>
</head>
<body>
    <p class="title">DAFTAR SISWA PKL BELUM DINILAI DUDIKA</p>
    <p class="title">JURUSAN {{ strtoupper($major->name) }}</p>
    <p class="meta">
        {{ $school->name ?? '' }}<br>
        Dicetak: {{ now()->translatedFormat('d F Y H:i') }} &nbsp;|&nbsp; Total: {{ $students->count() }} siswa
    </p>

    <table>
        <thead>
            <tr>
                <th class="c" style="width:28px">No</th>
                <th>Nama Siswa / NIS</th>
                <th>Kelas</th>
                <th>Selesai PKL</th>
                <th>DUDIKA</th>
                <th>Pembimbing DUDIKA</th>
                <th>Guru Pembimbing</th>
            </tr>
        </thead>
        <tbody> 
            @forelse ($students as $i => $p)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>
                        {{ $p->student?->name ?? '-' }}<br>
                        <span class="small">NIS: {{ $p->student?->nis ?? '-' }}</span>
                    </td>
                    <td>{{ $p->student?->studentClass?->name ?? '-' }}</td>
                                        @php
                        $end  = $p->end_date ? \Carbon\Carbon::parse($p->end_date)->startOfDay() : null;
                        $sisa = $end ? (int) now()->startOfDay()->diffInDays($end, false) : null;
                    @endphp
                    <td>
                        {{ $end?->translatedFormat('d M Y') ?? '-' }}
                        @if ($end)
                            <br>
                            <span class="small" style="{{ $sisa <= 0 ? 'color:#b91c1c;font-weight:bold' : '' }}">
                                @if ($sisa < 0)
                                    Selesai {{ abs($sisa) }} hari lalu
                                @elseif ($sisa === 0)
                                    Selesai hari ini
                                @else
                                    Masih PKL, sisa {{ $sisa }} hari
                                @endif
                            </span>
                        @endif
                    </td>
                    <td>{{ $p->dudika?->name ?? '-' }}</td>
                    <td>
                        {{ $p->dudika?->supervisor_name ?? '-' }}<br>
                        <span class="small">{{ $p->dudika?->supervisor_phone ?? '' }}</span>
                    </td>
                    <td>{{ $p->teacher?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="c">Semua siswa sudah dinilai.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>