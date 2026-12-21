<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class PklPlacement extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'presentation_uploaded_at' => 'datetime',
    ];

    protected static function booted()
    {
        // Hapus file presentasi dari storage saat penempatan dihapus
        static::deleted(function ($placement) {
            if ($placement->presentation_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($placement->presentation_path);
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

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function dudika()
    {
        return $this->belongsTo(Dudika::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function assessmentScheme()
    {
        return $this->belongsTo(AssessmentScheme::class);
    }

    public function journals()
    {
        return $this->hasMany(Journal::class, 'pkl_placement_id');
    }

    public function monitorings()
    {
        return $this->hasMany(Monitoring::class, 'pkl_placement_id');
    }

    public function pklAssessment()
    {
        return $this->hasOne(PklAssessment::class);
    }

    public function hasPresentation(): bool
    {
        return !empty($this->presentation_path);
    }
}
