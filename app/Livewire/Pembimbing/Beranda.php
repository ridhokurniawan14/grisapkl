<?php

namespace App\Livewire\Pembimbing;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Teacher;
use App\Models\PklPlacement;
use App\Models\Journal;
use App\Models\Announcement;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

#[Layout('components.layouts.app')]
#[Title('Beranda Guru - GrisaPKL')]
class Beranda extends Component
{
    public function render()
    {
        $user = Auth::user();
        $teacher = Teacher::where('user_id', $user->id)->first();

        // 1. Sapaan Berdasarkan Jam Lokal (WIB)
        $hour = Carbon::now('Asia/Jakarta')->format('H');
        if ($hour >= 4 && $hour < 11) {
            $greeting = 'Selamat Pagi,';
        } elseif ($hour >= 11 && $hour < 15) {
            $greeting = 'Selamat Siang,';
        } elseif ($hour >= 15 && $hour < 18) {
            $greeting = 'Selamat Sore,';
        } else {
            $greeting = 'Selamat Malam,';
        }

        // ==========================================
        // FUNGSI HELPER: FORMAT NO HP KE +62
        // ==========================================
        $formatPhone = function ($phone) {
            $phone = preg_replace('/[^0-9+]/', '', (string)$phone);

            if (str_starts_with($phone, '0')) {
                return '+62' . substr($phone, 1);
            } elseif (str_starts_with($phone, '62')) {
                return '+' . $phone;
            } elseif (!str_starts_with($phone, '+') && !empty($phone)) {
                return '+62' . $phone;
            }
            return $phone;
        };

        $totalSiswa = 0;
        $jurnalMenunggu = 0;
        $isTeacherComplete = false;
        $dudikaList = collect();
        $studentList = collect();
        $dudikaPendingCount = 0;
        $studentPendingCount = 0;

        // VARIABEL ABSENSI HARI INI
        $attendanceList = collect();
        $belumAbsenCount = 0;

        if ($teacher) {
            // A. CEK KELENGKAPAN PROFIL GURU
            $isTeacherComplete = !empty($teacher->subject) && !empty($teacher->signature_path);

            // B. AMBIL DATA PENEMPATAN SISWA
            $placements = PklPlacement::with(['student.user', 'student.studentClass', 'dudika.user'])
                ->where('teacher_id', $teacher->id)
                ->where('status', 'Aktif')
                ->get();

            $totalSiswa = $placements->count();

            // C. HITUNG JURNAL BUTUH VALIDASI
            $jurnalMenunggu = Journal::whereHas('pklPlacement', function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id)->where('status', 'Aktif');
            })->where('is_valid', false)->count();

            // D. CEK KELENGKAPAN DUDIKA & BUAT PESAN WA
            $dudikaList = $placements->pluck('dudika')->filter()->unique('id')->map(function ($d) use ($formatPhone, $placements) {
                $isComplete = !empty($d->head_name);

                $rawPhone = $d->supervisor_phone ?? '';
                $formattedPhone = $formatPhone($rawPhone);
                $emailDudika = $d->user?->email ?? 'Email_Belum_Terdaftar';

                $gender = $d->supervisor_gender ?? null;
                $sapaan = 'Bapak/Ibu';
                if (in_array(strtoupper($gender), ['L', 'LAKI-LAKI', 'PRIA'])) {
                    $sapaan = 'Bapak';
                } elseif (in_array(strtoupper($gender), ['P', 'W', 'PEREMPUAN', 'WANITA'])) {
                    $sapaan = 'Ibu';
                }

                $waText = "Halo {$sapaan} Pimpinan dari {$d->name},\n\nMohon kesediaannya untuk melengkapi data profil instansi di aplikasi GrisaPKL (grisapkl.smkpgri1giri.sch.id), khususnya data Nama Pimpinan Instansi.\n\nUntuk mempermudah proses login, silakan gunakan detail berikut:\nUsername: {$emailDudika}\nPassword Default: 12345\n\nTerima kasih atas kerjasamanya!";

                // Data detail untuk modal "Detail DUDIKA"
                $mapsUrl = ($d->latitude && $d->longitude)
                    ? 'https://www.google.com/maps/search/?api=1&query=' . $d->latitude . ',' . $d->longitude
                    : ($d->address ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($d->name . ' ' . $d->address) : null);

                $siswaDisini = $placements->where('dudika_id', $d->id)
                    ->map(fn ($p) => [
                        'name'  => $p->student?->user?->name ?? $p->student?->name ?? 'Siswa',
                        'field' => $p->pkl_field,
                    ])
                    ->values()
                    ->all();

                return [
                    'name' => $d->name,
                    'is_complete' => $isComplete,
                    'phone' => $formattedPhone,
                    'wa_message' => urlencode($waText),
                    'detail' => [
                        'name'             => $d->name,
                        'address'          => $d->address,
                        'head_name'        => $d->head_name,
                        'head_nip'         => $d->head_nip,
                        'supervisor_name'  => $d->supervisor_name,
                        'supervisor_nip'   => $d->supervisor_nip,
                        'supervisor_phone' => $d->supervisor_phone,
                        'wa_phone'         => ltrim($formattedPhone, '+'),
                        'email'            => $d->user?->email,
                        'maps_url'         => $mapsUrl,
                        'radius'           => $d->radius,
                        'students'         => $siswaDisini,
                    ],
                ];
            });
            $dudikaPendingCount = $dudikaList->where('is_complete', false)->count();

            // E. CEK KELENGKAPAN SISWA & BUAT PESAN WA
            $studentList = $placements->filter(function ($placement) {
                return $placement->student !== null;
            })->map(function ($placement) use ($formatPhone) {
                $student = $placement->student;
                $missing = [];

                if (empty($student->nisn)) $missing[] = 'NISN';
                if (empty($student->nis)) $missing[] = 'NIS';
                if (empty($student->birth_place)) $missing[] = 'Tempat Lahir';
                if (empty($student->birth_date)) $missing[] = 'Tanggal Lahir';
                if (empty($student->religion)) $missing[] = 'Agama';
                if (empty($student->gender)) $missing[] = 'Jenis Kelamin';
                if (empty($student->phone)) $missing[] = 'No. HP';
                if (empty($student->address)) $missing[] = 'Alamat Pribadi';
                if (empty($student->father_name)) $missing[] = 'Nama Ayah';
                if (empty($student->father_job)) $missing[] = 'Pekerjaan Ayah';
                if (empty($student->mother_name)) $missing[] = 'Nama Ibu';
                if (empty($student->mother_job)) $missing[] = 'Pekerjaan Ibu';
                if (empty($student->parent_phone)) $missing[] = 'No. HP Ortu';
                if (empty($student->parent_address) && empty($student->address)) $missing[] = 'Alamat Ortu';
                if (empty($placement->pkl_field)) $missing[] = 'Bidang Keahlian / Pekerjaan Siswa';

                $isComplete = count($missing) === 0;

                $rawPhone = $student->phone ?? ($student->user->phone ?? '');
                $formattedPhone = $formatPhone($rawPhone);

                $studentName = $student->user->name ?? 'Siswa';
                $missingStr = implode(', ', $missing);

                $waText = "Halo {$studentName}, mohon segera lengkapi data profil kamu di aplikasi GrisaPKL ya.\n\nData yang saat ini masih kosong: *{$missingStr}*.\n\nSegera dilengkapi agar tidak menghambat penulisan laporan jurnal. Terima kasih!";

                // Data detail untuk modal "Data Siswa"
                $gender = strtoupper((string) $student->gender);
                $genderFull = in_array($gender, ['L', 'LAKI-LAKI']) ? 'Laki-laki'
                    : (in_array($gender, ['P', 'PEREMPUAN']) ? 'Perempuan' : $student->gender);
                $birth = trim(($student->birth_place ?? '') . ($student->birth_date
                    ? ', ' . Carbon::parse($student->birth_date)->translatedFormat('d F Y') : ''), ', ');

                $detail = [
                    'name'     => $studentName,
                    'class'    => $student->studentClass?->name,
                    'dudika'   => $placement->dudika?->name,
                    'missing'  => $missing,
                    'wa_phone' => ltrim($formattedPhone, '+'),
                    'sections' => [
                        ['title' => 'Data Pribadi', 'rows' => [
                            ['label' => 'NIS', 'value' => $student->nis],
                            ['label' => 'NISN', 'value' => $student->nisn],
                            ['label' => 'Tempat, Tgl Lahir', 'value' => $birth ?: null],
                            ['label' => 'Jenis Kelamin', 'value' => $genderFull ?: null],
                            ['label' => 'Agama', 'value' => $student->religion],
                            ['label' => 'No. HP', 'value' => $student->phone],
                            ['label' => 'Alamat', 'value' => $student->address],
                        ]],
                        ['title' => 'Data PKL', 'rows' => [
                            ['label' => 'DUDIKA', 'value' => $placement->dudika?->name],
                            ['label' => 'Bidang Keahlian', 'value' => $placement->pkl_field],
                            ['label' => 'Periode', 'value' => ($placement->start_date && $placement->end_date)
                                ? Carbon::parse($placement->start_date)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($placement->end_date)->translatedFormat('d M Y')
                                : null],
                        ]],
                        ['title' => 'Data Orang Tua', 'rows' => [
                            ['label' => 'Nama Ayah', 'value' => $student->father_name],
                            ['label' => 'Pekerjaan Ayah', 'value' => $student->father_job],
                            ['label' => 'Nama Ibu', 'value' => $student->mother_name],
                            ['label' => 'Pekerjaan Ibu', 'value' => $student->mother_job],
                            ['label' => 'No. HP Ortu', 'value' => $student->parent_phone],
                            ['label' => 'Alamat Ortu', 'value' => $student->parent_address ?: $student->address],
                        ]],
                    ],
                ];

                return [
                    'name' => $studentName,
                    'is_complete' => $isComplete,
                    'phone' => $formattedPhone,
                    'wa_message' => urlencode($waText),
                    'detail' => $detail,
                ];
            })->values();

            $studentPendingCount = $studentList->where('is_complete', false)->count();

            // ==========================================
            // F. CEK ABSENSI / JURNAL HARI INI
            // ==========================================
            $today = Carbon::today();

            // Hanya siswa yang HARI INI masih dalam periode PKL (start_date s/d end_date).
            // Siswa yang sudah selesai / belum mulai PKL tidak perlu absen.
            $sedangPkl = $placements->filter(function ($placement) use ($today) {
                if ($placement->student === null) return false;
                if ($placement->start_date && $today->lt(Carbon::parse($placement->start_date)->startOfDay())) return false;
                if ($placement->end_date && $today->gt(Carbon::parse($placement->end_date)->startOfDay())) return false;
                return true;
            });

            // Ambil jurnal hari ini sekaligus (1 query, bukan per siswa)
            $jurnalHariIni = Journal::whereIn('pkl_placement_id', $sedangPkl->pluck('id'))
                ->whereDate('date', $today)
                ->get()
                ->keyBy('pkl_placement_id');

            $attendanceList = $sedangPkl->map(function ($placement) use ($formatPhone, $jurnalHariIni) {
                $student = $placement->student;
                $studentName = $student->user->name ?? 'Siswa';

                // PERBAIKAN 1: Gunakan kolom 'date' untuk mencari data hari ini
                $absenHariIni = $jurnalHariIni->get($placement->id);

                // PERBAIKAN 2: Gunakan kolom 'attend_status' sesuai struktur tabelmu
                $statusAbsen = $absenHariIni ? $absenHariIni->attend_status : 'Belum Absen';

                $rawPhone = $student->phone ?? ($student->user->phone ?? '');
                $formattedPhone = $formatPhone($rawPhone);

                $waText = "Halo {$studentName}, Bapak/Ibu guru mengingatkan jangan lupa untuk mengisi absensi/jurnal PKL hari ini ya. Semangat dan jaga kesehatan selalu!";

                return [
                    'name' => $studentName,
                    'status' => $statusAbsen,
                    'phone' => $formattedPhone,
                    'wa_message' => urlencode($waText)
                ];
            })->values();

            $belumAbsenCount = $attendanceList->where('status', 'Belum Absen')->count();
        }

        // 3. Tarik Data Pengumuman
        $announcements = Announcement::where('is_active', 1)
            ->whereIn('target_audience', ['Umum', 'Guru'])
            ->latest()
            ->get();

        return view('livewire.pembimbing.beranda', [
            'user' => $user,
            'teacher' => $teacher,
            'greeting' => $greeting,
            'totalSiswa' => $totalSiswa,
            'jurnalMenunggu' => $jurnalMenunggu,
            'announcements' => $announcements,
            'isTeacherComplete' => $isTeacherComplete,
            'dudikaList' => $dudikaList,
            'dudikaPendingCount' => $dudikaPendingCount,
            'studentList' => $studentList,
            'studentPendingCount' => $studentPendingCount,
            'attendanceList' => $attendanceList, // Parsing data absen ke blade
            'belumAbsenCount' => $belumAbsenCount, // Parsing jumlah yg belum absen ke blade
        ]);
    }
}
