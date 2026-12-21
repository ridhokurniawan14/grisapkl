<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PresentasiPklExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithEvents, WithTitle
{
    protected int $no = 0;

    /**
     * @param Collection $placements  Daftar PklPlacement (sudah difilter)
     * @param string     $filterInfo  Keterangan filter yang aktif (ditulis di atas tabel)
     */
    public function __construct(
        protected Collection $placements,
        protected string $filterInfo = 'Semua Data',
    ) {
    }

    public function collection()
    {
        return $this->placements;
    }

    public function title(): string
    {
        return 'Presentasi PKL';
    }

    public function headings(): array
    {
        return [
            ['REKAP UPLOAD PRESENTASI PKL'],
            ['Filter: ' . $this->filterInfo . '  |  Dicetak: ' . now()->translatedFormat('d F Y H:i')],
            [],
            ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Jurusan', 'DUDIKA', 'Guru Pembimbing', 'No. HP Siswa', 'Status', 'Tanggal Upload', 'Link File'],
        ];
    }

    public function map($p): array
    {
        return [
            ++$this->no,
            $p->student?->nis ?? '-',
            $p->student?->name ?? '-',
            $p->student?->studentClass?->name ?? '-',
            $p->student?->studentClass?->major?->name ?? '-',
            $p->dudika?->name ?? '-',
            $p->teacher?->name ?? '-',
            $p->student?->phone ? ' ' . $p->student->phone : '-', // spasi agar 0 di depan tidak hilang
            $p->presentation_path ? 'Sudah Upload' : 'Belum Upload',
            $p->presentation_uploaded_at?->format('d/m/Y H:i') ?? '-',
            $p->presentation_path ? url(Storage::url($p->presentation_path)) : '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            2 => ['font' => ['italic' => true, 'color' => ['rgb' => '555555']]],
            4 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '3525CD']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = 4 + $this->placements->count();

                $sheet->getStyle("A4:K{$lastRow}")->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // Warnai kolom status
                for ($row = 5; $row <= $lastRow; $row++) {
                    $sudah = $sheet->getCell("I{$row}")->getValue() === 'Sudah Upload';
                    $sheet->getStyle("I{$row}")->getFont()->setBold(true)
                        ->getColor()->setRGB($sudah ? '15803D' : 'B91C1C');
                }

                $sheet->freezePane('A5');
            },
        ];
    }
}
