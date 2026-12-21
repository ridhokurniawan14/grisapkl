<?php

namespace App\Support;

use App\Jobs\GenerateLaporanPdfJob;
use App\Models\PklPlacement;
use Illuminate\Support\Facades\DB;

/**
 * Deteksi laporan yang "nyangkut" di status processing:
 * statusnya processing, tapi job-nya sudah tidak ada di antrian (jobs)
 * — misalnya karena worker crash dan job-nya masuk failed_jobs.
 */
class LaporanQueue
{
    protected static ?array $pendingIds = null;

    /** ID penempatan yang job GenerateLaporanPdfJob-nya masih ada di antrian */
    public static function pendingPlacementIds(): array
    {
        if (static::$pendingIds !== null) {
            return static::$pendingIds;
        }

        $ids = [];

        DB::table('jobs')
            ->where('payload', 'like', '%GenerateLaporanPdfJob%')
            ->pluck('payload')
            ->each(function ($payload) use (&$ids) {
                try {
                    $command = json_decode($payload, true)['data']['command'] ?? null;
                    $job = $command ? unserialize($command) : null;
                    if ($job instanceof GenerateLaporanPdfJob) {
                        $ids[] = (int) $job->placementId;
                    }
                } catch (\Throwable $e) {
                    // payload rusak: abaikan
                }
            });

        return static::$pendingIds = array_values(array_unique($ids));
    }

    /** Status processing tapi tidak ada job-nya di antrian (beri jeda 2 menit) */
    public static function isStuck(PklPlacement $placement): bool
    {
        return $placement->file_laporan_path === 'processing'
            && $placement->updated_at
            && $placement->updated_at->lt(now()->subMinutes(2))
            && !in_array((int) $placement->id, static::pendingPlacementIds(), true);
    }

    /** Set processing & kirim ulang job generate laporan */
    public static function dispatch(PklPlacement $placement, ?int $userId = null): void
    {
        $placement->update(['file_laporan_path' => 'processing']);
        $placement->touch();

        GenerateLaporanPdfJob::dispatch((int) $placement->id, (int) $userId);
    }

    public static function flushCache(): void
    {
        static::$pendingIds = null;
    }
}
