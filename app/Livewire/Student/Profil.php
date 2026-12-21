<?php

namespace App\Livewire\Student;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads; // WAJIB UNTUK UPLOAD
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\PklPlacement;
use App\Models\SchoolProfile;

#[Layout('components.layouts.app')]
#[Title('Profil Siswa - PKL Connect')]
class Profil extends Component
{
    use WithFileUploads;

    public $pklPlacement;
    public $student;
    public $newProfilePhoto; // Penampung foto baru
    public $presentationFile; // Penampung file presentasi (PDF)

    public function mount()
    {
        $this->student = \App\Models\Student::with('studentClass')
            ->where('user_id', Auth::id())
            ->first();

        // Ambil data PKL placement siswa login
        $this->pklPlacement = PklPlacement::where(
            'student_id',
            $this->student?->id
        )->first();
    }

    // Fungsi otomatis berjalan saat siswa memilih foto baru
    public function updatedNewProfilePhoto()
    {
        $this->validate([
            'newProfilePhoto' => 'image|max:2048', // Maksimal 2MB
        ]);

        if ($this->student) {
            // Hapus foto lama jika ada
            if ($this->student->avatar && Storage::disk('public')->exists($this->student->avatar)) {
                Storage::disk('public')->delete($this->student->avatar);
            }

            // Simpan foto baru
            $path = $this->newProfilePhoto->store('students/avatars', 'public');

            // Simpan ke database (Pastikan di tabel students ada kolom 'avatar' atau 'photo_path')
            // Ubah 'avatar' menjadi nama kolom fotomu yang sebenarnya jika berbeda
            $this->student->update([
                'avatar' => $path
            ]);

            // Refresh data
            $this->student->refresh();
        }
    }
    // Fungsi untuk menerima gambar dari Kamera Live (Base64)
    public function saveBase64Photo($base64Data)
    {
        if ($this->student) {
            // Pecah data base64
            $image_parts = explode(";base64,", $base64Data);
            $image_base64 = base64_decode($image_parts[1]);

            // Buat nama file unik
            $filename = 'students/avatars/' . uniqid() . '.jpg';

            // Simpan ke storage public
            Storage::disk('public')->put($filename, $image_base64);

            // Hapus foto lama jika ada
            if ($this->student->avatar && Storage::disk('public')->exists($this->student->avatar)) {
                Storage::disk('public')->delete($this->student->avatar);
            }

            // Update ke database
            $this->student->update([
                'avatar' => $filename
            ]);

            $this->student->refresh();
        }
    }
    // =========================================================
    // UPLOAD / GANTI FILE PRESENTASI PKL (PDF)
    // =========================================================
    // Validasi langsung saat file dipilih, supaya siswa tahu lebih awal
    public function updatedPresentationFile()
    {
        try {
            $this->validateOnly('presentationFile', [
                'presentationFile' => 'nullable|file|mimes:pdf|max:5120',
            ], [
                'presentationFile.mimes' => 'File harus berformat PDF.',
                'presentationFile.max'   => 'Ukuran file terlalu besar. Maksimal 5 MB, silakan kompres PDF-nya dulu.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->reset('presentationFile');
            throw $e;
        }
    }

    public function savePresentation()
    {
        $this->validate([
            'presentationFile' => 'required|file|mimes:pdf|max:5120', // Maks 5MB (hemat storage server)
        ], [
            'presentationFile.required'  => 'Pilih file PDF terlebih dahulu.',
            'presentationFile.mimes'     => 'File harus berformat PDF.',
            'presentationFile.max'       => 'Ukuran file terlalu besar. Maksimal 5 MB, silakan kompres PDF-nya dulu.',
        ]);

        $student = \App\Models\Student::where('user_id', Auth::id())->first();

        // Siswa nonaktif tidak boleh upload
        if (!$student || !$student->is_active) {
            $this->reset('presentationFile');
            $this->addError('presentationFile', 'Akun kamu tidak aktif. Hubungi admin.');
            return;
        }

        // Jadwal upload harus sedang dibuka admin
        $school = SchoolProfile::first();
        if (!$school || !$school->isPresentationUploadOpen()) {
            $this->reset('presentationFile');
            $this->addError('presentationFile', 'Jadwal upload presentasi sedang ditutup.');
            return;
        }

        $placement = $student->currentPlacement();
        if (!$placement) {
            $this->reset('presentationFile');
            $this->addError('presentationFile', 'Kamu belum memiliki penempatan PKL.');
            return;
        }

        $oldPath = $placement->presentation_path;
        $path = $this->presentationFile->store('presentasi', 'public');

        $placement->update([
            'presentation_path'          => $path,
            'presentation_original_name' => mb_substr($this->presentationFile->getClientOriginalName(), 0, 250),
            'presentation_uploaded_at'   => now(),
        ]);

        // Hapus file lama setelah file baru tersimpan
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->reset('presentationFile');
        session()->flash('presentation_success', $oldPath
            ? 'File presentasi berhasil diganti!'
            : 'File presentasi berhasil diupload!');
    }

    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        return redirect()->route('login');
    }

    public function render()
    {
        $school = SchoolProfile::first();

        return view('livewire.student.profil', [
            'presentationPlacement' => $this->student?->currentPlacement(),
            'presentationOpen'      => (bool) $school?->isPresentationUploadOpen(),
            'presentationSchedule'  => $school?->presentationScheduleText(),
        ]);
    }
}
