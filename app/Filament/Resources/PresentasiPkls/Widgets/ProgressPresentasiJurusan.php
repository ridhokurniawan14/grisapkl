<?php

namespace App\Filament\Resources\PresentasiPkls\Widgets;

use App\Models\Major;
use App\Models\SchoolProfile;
use App\Support\PresentasiProgress;
use Filament\Widgets\Widget;

class ProgressPresentasiJurusan extends Widget
{
    protected string $view = 'filament.widgets.progress-presentasi-jurusan';

    protected int | string | array $columnSpan = 'full';

    public ?int $selectedMajorId = null;

    public function lihatBelumUpload(int $majorId): void
    {
        $this->selectedMajorId = $majorId;
        $this->dispatch('open-modal', id: 'modal-belum-upload-presentasi');
    }

    protected function getViewData(): array
    {
        $school = SchoolProfile::first();

        return [
            'summary'       => PresentasiProgress::summary(),
            'scheduleText'  => $school?->presentationScheduleText(),
            'scheduleOpen'  => (bool) $school?->isPresentationUploadOpen(),
            'selectedMajor' => $this->selectedMajorId ? Major::find($this->selectedMajorId) : null,
            'belumUpload'   => $this->selectedMajorId
                ? PresentasiProgress::belumUpload($this->selectedMajorId)
                : collect(),
        ];
    }
}
