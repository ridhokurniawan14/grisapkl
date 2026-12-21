<?php

namespace App\Filament\Resources\PresentasiPkls\Pages;

use App\Exports\PresentasiPklExport;
use App\Filament\Resources\PresentasiPkls\PresentasiPklResource;
use App\Filament\Resources\PresentasiPkls\Widgets\ProgressPresentasiJurusan;
use App\Models\Major;
use App\Models\Student;
use App\Models\Teacher;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListPresentasiPkls extends ListRecords
{
    protected static string $resource = PresentasiPklResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Download Excel')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(fn () => $this->downloadExcel()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProgressPresentasiJurusan::class,
        ];
    }

    /** Download Excel sesuai filter yang sedang aktif (yang sudah di-"Cari Data") */
    public function downloadExcel()
    {
        $filters = $this->tableFilters ?? [];
        $active = [];

        if ($v = $filters['major_id']['value'] ?? null) {
            $active[] = 'Jurusan: ' . (Major::find($v)?->name ?? '-');
        }
        if ($v = $filters['teacher_id']['value'] ?? null) {
            $active[] = 'Guru: ' . (Teacher::find($v)?->name ?? '-');
        }
        if ($v = $filters['upload_status']['value'] ?? null) {
            $active[] = 'Status: ' . ($v === 'sudah' ? 'Sudah Upload' : 'Belum Upload');
        }
        if ($v = $filters['student_id']['value'] ?? null) {
            $active[] = 'Siswa: ' . (Student::find($v)?->name ?? '-');
        }
        if ($search = $this->getTableSearch()) {
            $active[] = 'Pencarian: ' . $search;
        }

        // Tanpa filter, tabel sengaja dikosongkan; untuk Excel ambil semua data aktif
        $query = empty(array_filter([
            $filters['major_id']['value'] ?? null,
            $filters['teacher_id']['value'] ?? null,
            $filters['upload_status']['value'] ?? null,
            $filters['student_id']['value'] ?? null,
        ]))
            ? $this->filterTableQuery(PresentasiPklResource::getEloquentQuery())
            : $this->getFilteredTableQuery();

        $placements = $query
            ->with(['student.studentClass.major', 'dudika', 'teacher'])
            ->get()
            ->sortBy(fn ($p) => ($p->student?->studentClass?->name ?? '') . '|' . ($p->student?->name ?? ''))
            ->values();

        if ($placements->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data untuk diunduh')
                ->body('Coba ubah filter lalu klik Cari Data.')
                ->warning()
                ->send();

            return null;
        }

        $suffix = match ($filters['upload_status']['value'] ?? null) {
            'sudah' => '_Sudah_Upload',
            'belum' => '_Belum_Upload',
            default => '',
        };

        return Excel::download(
            new PresentasiPklExport($placements, $active ? implode(', ', $active) : 'Semua Data'),
            'Rekap_Presentasi_PKL' . $suffix . '_' . now()->format('Ymd_His') . '.xlsx'
        );
    }
}
