<?php

namespace App\Support;

use App\Models\Major;
use App\Models\PklPlacement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PresentasiProgress
{
    /** Penempatan PKL aktif di tahun ajaran aktif */
    public static function activePlacements(): Builder
    {
        return PklPlacement::query()
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->where('status', 'Aktif');
    }

    /** Ringkasan per jurusan: total, sudah upload, belum, persen */
    public static function summary(): Collection
    {
        $placements = static::activePlacements()
            ->with('student.studentClass')
            ->get(['id', 'student_id', 'presentation_path']);

        $grouped = $placements->groupBy(fn ($p) => $p->student?->studentClass?->major_id);

        return Major::orderBy('name')->get()
            ->map(function ($major) use ($grouped) {
                $items = $grouped->get($major->id, collect());
                $total = $items->count();
                $done  = $items->filter(fn ($p) => !empty($p->presentation_path))->count();

                return [
                    'id'      => $major->id,
                    'name'    => $major->name,
                    'total'   => $total,
                    'done'    => $done,
                    'pending' => $total - $done,
                    'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                ];
            })
            ->filter(fn ($m) => $m['total'] > 0)
            ->values();
    }

    /** Daftar penempatan yang BELUM upload presentasi untuk satu jurusan */
    public static function belumUpload(int $majorId): Collection
    {
        return static::activePlacements()
            ->whereHas('student.studentClass', fn ($q) => $q->where('major_id', $majorId))
            ->whereNull('presentation_path')
            ->with(['student.studentClass', 'dudika', 'teacher'])
            ->get()
            ->sortBy(fn ($p) => ($p->student?->studentClass?->name ?? '') . '|' . ($p->student?->name ?? ''))
            ->values();
    }
}
