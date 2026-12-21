<?php

namespace App\Filament\Resources\PresentasiPkls\Pages;

use App\Filament\Resources\PresentasiPkls\PresentasiPklResource;
use App\Filament\Resources\PresentasiPkls\Widgets\ProgressPresentasiJurusan;
use Filament\Resources\Pages\ListRecords;

class ListPresentasiPkls extends ListRecords
{
    protected static string $resource = PresentasiPklResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            ProgressPresentasiJurusan::class,
        ];
    }
}
