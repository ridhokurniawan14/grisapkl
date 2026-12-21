<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity; // ← v5
use Spatie\Activitylog\Support\LogOptions;            // ← v5

class SchoolProfile extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'presentation_upload_start' => 'date',
        'presentation_upload_end'   => 'date',
    ];

    protected static function booted()
    {
        static::updating(function ($profile) {
            if ($profile->isDirty('logo_path') && $profile->getOriginal('logo_path')) {
                Storage::disk('public')->delete($profile->getOriginal('logo_path'));
            }
            if ($profile->isDirty('signature_path') && $profile->getOriginal('signature_path')) {
                Storage::disk('public')->delete($profile->getOriginal('signature_path'));
            }
        });

        static::deleted(function ($profile) {
            if ($profile->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            if ($profile->signature_path) {
                Storage::disk('public')->delete($profile->signature_path);
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logUnguarded()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Apakah jadwal upload presentasi PKL sedang dibuka?
     * Terbuka mulai awal hari tanggal mulai s/d akhir hari tanggal selesai.
     */
    public function isPresentationUploadOpen(): bool
    {
        if (!$this->presentation_upload_start || !$this->presentation_upload_end) {
            return false;
        }

        return now()->between(
            $this->presentation_upload_start->copy()->startOfDay(),
            $this->presentation_upload_end->copy()->endOfDay()
        );
    }

    /** Teks jadwal, misal: "1 Jan 2027 s/d 15 Jan 2027" (null jika belum diatur) */
    public function presentationScheduleText(): ?string
    {
        if (!$this->presentation_upload_start || !$this->presentation_upload_end) {
            return null;
        }

        return $this->presentation_upload_start->translatedFormat('d M Y')
            . ' s/d ' . $this->presentation_upload_end->translatedFormat('d M Y');
    }
}
