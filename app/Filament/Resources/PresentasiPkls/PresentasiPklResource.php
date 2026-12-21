<?php

namespace App\Filament\Resources\PresentasiPkls;

use App\Filament\Resources\PresentasiPkls\Pages\ListPresentasiPkls;
use App\Filament\Resources\PresentasiPkls\Tables\PresentasiPklsTable;
use App\Models\PklPlacement;
use App\Support\PresentasiProgress;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PresentasiPklResource extends Resource
{
    protected static ?string $model = PklPlacement::class;

    protected static ?string $slug = 'presentasi-pkl';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PresentationChartBar;

    protected static ?string $navigationLabel = 'Presentasi PKL';
    protected static ?string $modelLabel = 'Presentasi PKL';
    protected static ?string $pluralModelLabel = 'Data Presentasi PKL';
    protected static string | \UnitEnum | null $navigationGroup = 'Data PKL';
    protected static ?int $navigationSort = 12;

    /** Hanya penempatan aktif di tahun ajaran aktif */
    public static function getEloquentQuery(): Builder
    {
        return PresentasiProgress::activePlacements()
            ->with(['student.studentClass', 'dudika', 'teacher']);
    }

    public static function table(Table $table): Table
    {
        return PresentasiPklsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getWidgets(): array
    {
        return [
            Widgets\ProgressPresentasiJurusan::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPresentasiPkls::route('/'),
        ];
    }
}
