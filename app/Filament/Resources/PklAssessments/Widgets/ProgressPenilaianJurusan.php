<?php

namespace App\Filament\Resources\PklAssessments\Widgets;

use App\Models\Major;
use App\Support\PenilaianProgress;
use Filament\Widgets\Widget;

class ProgressPenilaianJurusan extends Widget
{
    protected string $view = 'filament.widgets.progress-penilaian-jurusan';

    protected int | string | array $columnSpan = 'full';

    public ?int $selectedMajorId = null;

    public function lihatBelumDinilai(int $majorId): void
    {
        $this->selectedMajorId = $majorId;
        $this->dispatch('open-modal', id: 'modal-belum-dinilai');
    }

    protected function getViewData(): array
    {
        return [
            'summary'       => PenilaianProgress::summary(),
            'selectedMajor' => $this->selectedMajorId ? Major::find($this->selectedMajorId) : null,
            'belumDinilai'  => $this->selectedMajorId
                ? PenilaianProgress::belumDinilai($this->selectedMajorId)
                : collect(),
        ];
    }
}