<?php

namespace App\Jobs;

use App\Exports\MonitoringExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ExportMonitoringExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $ids;
    public int $userId;

    public $timeout = 900;
    public $tries = 1;

    public function __construct(array $ids, int $userId)
    {
        $this->ids = $ids;
        $this->userId = $userId;
    }

    public function handle(): void
    {
        ini_set('memory_limit', '1024M');

        $disk = Storage::disk('public');

        // Bersihkan file export lama (lebih dari 1 hari)
        foreach ($disk->files('exports') as $old) {
            if ($disk->lastModified($old) < now()->subDay()->getTimestamp()) {
                $disk->delete($old);
            }
        }

        // Nama acak supaya link tidak bisa ditebak orang lain
        $fileName = 'exports/Data_Monitoring_PKL_' . now()->format('Ymd_His') . '_' . Str::random(8) . '.xlsx';

        Excel::store(new MonitoringExport($this->ids), $fileName, 'public');

        $user = \App\Models\User::find($this->userId);
        if ($user) {
            \Filament\Notifications\Notification::make()
                ->title('Excel Monitoring Siap!')
                ->body('File Data Monitoring PKL sudah selesai dibuat.')
                ->success()
                ->actions([
                    \Filament\Actions\Action::make('download')
                        ->label('Download')
                        ->url($disk->url($fileName))
                        ->openUrlInNewTab(),
                ])
                ->sendToDatabase($user);
        }
    }

    public function failed(?\Throwable $e): void
    {
        Log::error('Gagal Export Excel Monitoring: ' . $e?->getMessage());

        $user = \App\Models\User::find($this->userId);
        if ($user) {
            \Filament\Notifications\Notification::make()
                ->title('Export Excel Gagal')
                ->body('File Excel monitoring gagal dibuat. Silakan coba lagi.')
                ->danger()
                ->sendToDatabase($user);
        }
    }
}