<?php

namespace App\Support;

use App\Models\Major;
use App\Models\PklPlacement;
use Illuminate\Support\Collection;

class PenilaianProgress
{
    protected static function activePlacements()
    {
        return PklPlacement::query()
            ->whereHas('academicYear', fn ($q) => $q->where('is_active', true))
            ->where('status', 'Aktif');
    }

    /** Ringkasan per jurusan: total, sudah dinilai, belum, persen */
    public static function summary(): Collection
    {
        $placements = static::activePlacements()
            ->with('student.studentClass')
            ->withExists('pklAssessment')
            ->get();

        $grouped = $placements->groupBy(fn ($p) => $p->student?->studentClass?->major_id);

        return Major::orderBy('name')->get()
            ->map(function ($major) use ($grouped) {
                $items = $grouped->get($major->id, collect());
                $total = $items->count();
                $done  = $items->filter(fn ($p) => (bool) $p->pkl_assessment_exists)->count();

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

    /** Daftar penempatan yang BELUM dinilai untuk satu jurusan */
    public static function belumDinilai(int $majorId): Collection
    {
        return static::activePlacements()
            ->whereHas('student.studentClass', fn ($q) => $q->where('major_id', $majorId))
            ->whereDoesntHave('pklAssessment')
            ->with(['student.studentClass', 'dudika', 'teacher'])
            ->get()
            ->sortBy(fn ($p) => ($p->end_date ? \Carbon\Carbon::parse($p->end_date)->format('Y-m-d') : '9999-12-31')
                . '|' . ($p->student?->studentClass?->name ?? '')
                . '|' . ($p->student?->name ?? ''))
            ->values();
    }
}