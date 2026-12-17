<?php

namespace App\Console\Commands;

use App\Models\PklPlacement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GrisaWatchdog extends Command
{
    protected $signature = 'grisa:watchdog';

    protected $description = 'Cek job queue yang hang dan laporan yang nyangkut processing';

    public function handle(): int
    {
        // 1. Laporan nyangkut "processing" lebih dari 60 menit -> reset
        $stuck = PklPlacement::where('file_laporan_path', 'processing')
            ->where('updated_at', '<', now()->subMinutes(60))
            ->update(['file_laporan_path' => null]);

        if ($stuck > 0) {
            Log::warning("WATCHDOG: reset {$stuck} laporan yang nyangkut 'processing'");
        }

        // 2. Job dipegang worker lebih dari 22 menit (timeout job terbesar 20 menit) = hang
        $hungIds = DB::table('jobs')
            ->whereNotNull('reserved_at')
            ->where('reserved_at', '<', now()->subMinutes(22)->getTimestamp())
            ->pluck('id');

        if ($hungIds->isNotEmpty()) {
            // Lepas job-nya supaya worker baru bisa langsung mengambil ulang
            DB::table('jobs')->whereIn('id', $hungIds)->update(['reserved_at' => null]);

            Log::warning('WATCHDOG: job hang terdeteksi, worker akan dimatikan', [
                'job_ids' => $hungIds->all(),
            ]);

            return 2; // kode khusus: suruh watchdog.ps1 mematikan worker
        }

        return self::SUCCESS;
    }
}