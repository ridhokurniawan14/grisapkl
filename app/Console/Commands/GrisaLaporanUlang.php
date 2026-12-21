<?php

namespace App\Console\Commands;

use App\Models\PklPlacement;
use App\Support\LaporanQueue;
use Illuminate\Console\Command;

class GrisaLaporanUlang extends Command
{
    protected $signature = 'grisa:laporan-ulang {--reset : Hanya reset status (tanpa generate ulang)}';

    protected $description = 'Proses ulang laporan PKL yang nyangkut di status "processing" (job-nya sudah hilang dari antrian)';

    public function handle(): int
    {
        $stuck = PklPlacement::where('file_laporan_path', 'processing')->get()
            ->filter(fn ($p) => !in_array((int) $p->id, LaporanQueue::pendingPlacementIds(), true));

        if ($stuck->isEmpty()) {
            $this->info('Tidak ada laporan yang nyangkut.');
            return self::SUCCESS;
        }

        foreach ($stuck as $placement) {
            if ($this->option('reset')) {
                $placement->update(['file_laporan_path' => null]);
            } else {
                LaporanQueue::dispatch($placement, null);
            }
        }

        $this->info($this->option('reset')
            ? "{$stuck->count()} laporan di-reset (tombol Generate muncul lagi)."
            : "{$stuck->count()} laporan dikirim ulang ke antrian. Pastikan queue worker jalan.");

        return self::SUCCESS;
    }
}
