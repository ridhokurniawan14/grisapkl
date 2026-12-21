<?php

namespace App\Filament\Resources\PresentasiPkls\Tables;

use App\Models\Major;
use App\Models\PklPlacement;
use App\Models\Teacher;
use App\Support\PresentasiProgress;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class PresentasiPklsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->deferLoading()
            ->defaultSort('presentation_uploaded_at', 'desc')
            ->modifyQueryUsing(function (Builder $query, Table $table) {
                $filters = $table->getLivewire()->tableFilters ?? [];

                $hasFilter = !empty($filters['major_id']['value'])
                    || !empty($filters['student_id']['value'])
                    || !empty($filters['teacher_id']['value'])
                    || !empty($filters['upload_status']['value']);

                if (!$hasFilter) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->emptyStateHeading('Silakan Cari Data Terlebih Dahulu')
            ->emptyStateDescription('Pilih Jurusan, Guru Pembimbing, Status Upload, atau Cari Nama Siswa, lalu klik tombol Cari Data.')
            ->emptyStateIcon('heroicon-o-magnifying-glass-circle')
            ->columns([
                TextColumn::make('student.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (PklPlacement $record) => 'NIS: ' . ($record->student?->nis ?? '-')),

                TextColumn::make('student.studentClass.name')
                    ->label('Kelas'),

                TextColumn::make('dudika.name')
                    ->label('DUDIKA')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('teacher.name')
                    ->label('Guru Pembimbing')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('presentation_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (PklPlacement $record) => $record->presentation_path ? 'Sudah Upload' : 'Belum Upload')
                    ->color(fn (string $state) => $state === 'Sudah Upload' ? 'success' : 'danger'),

                TextColumn::make('presentation_uploaded_at')
                    ->label('Tanggal Upload')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('major_id')
                    ->label('Filter Jurusan')
                    ->options(fn () => Major::orderBy('name')->pluck('name', 'id'))
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereHas('student.studentClass', fn ($q) => $q->where('major_id', $data['value']));
                        }
                    }),

                SelectFilter::make('teacher_id')
                    ->label('Guru Pembimbing')
                    ->options(fn () => Teacher::whereIn(
                        'id',
                        PresentasiProgress::activePlacements()->select('teacher_id')
                    )->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->where('teacher_id', $data['value']);
                        }
                    }),

                SelectFilter::make('upload_status')
                    ->label('Status Upload')
                    ->options([
                        'sudah' => 'Sudah Upload',
                        'belum' => 'Belum Upload',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (($data['value'] ?? null) === 'sudah') {
                            $query->whereNotNull('presentation_path');
                        } elseif (($data['value'] ?? null) === 'belum') {
                            $query->whereNull('presentation_path');
                        }
                    }),

                SelectFilter::make('student_id')
                    ->label('Cari Nama Siswa')
                    ->options(fn () => \App\Models\Student::whereIn(
                        'id',
                        PresentasiProgress::activePlacements()->select('student_id')
                    )->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['value'])) {
                            $query->where('student_id', $data['value']);
                        }
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->deferFilters()
            ->filtersApplyAction(
                fn (Action $action) => $action
                    ->label('Cari Data')
                    ->icon('heroicon-m-magnifying-glass')
                    ->extraAttributes(['class' => 'ml-auto justify-end w-full sm:w-auto mt-4'])
                    ->button()
            )
            ->recordActions([
                ActionGroup::make([
                    Action::make('lihat')
                        ->label('Lihat PDF')
                        ->icon('heroicon-o-eye')
                        ->color('info')
                        ->url(fn (PklPlacement $record) => Storage::url($record->presentation_path))
                        ->openUrlInNewTab()
                        ->visible(fn (PklPlacement $record) => !empty($record->presentation_path)),

                    Action::make('download')
                        ->label('Download')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->visible(fn (PklPlacement $record) => !empty($record->presentation_path))
                        ->action(function (PklPlacement $record) {
                            if (!Storage::disk('public')->exists($record->presentation_path)) {
                                Notification::make()->title('File tidak ditemukan di server.')->danger()->send();
                                return null;
                            }

                            $name = 'Presentasi_PKL_' . str_replace(' ', '_', $record->student?->name ?? 'Siswa') . '.pdf';

                            return Storage::disk('public')->download($record->presentation_path, $name);
                        }),

                    Action::make('hapus_file')
                        ->label('Hapus File')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn (PklPlacement $record) => !empty($record->presentation_path))
                        ->requiresConfirmation()
                        ->modalHeading('Hapus File Presentasi?')
                        ->modalDescription('File presentasi siswa ini akan dihapus dan statusnya kembali menjadi "Belum Upload".')
                        ->action(function (PklPlacement $record) {
                            Storage::disk('public')->delete($record->presentation_path);
                            $record->update([
                                'presentation_path'          => null,
                                'presentation_original_name' => null,
                                'presentation_uploaded_at'   => null,
                            ]);

                            Notification::make()->title('File presentasi dihapus.')->success()->send();
                        }),
                ])->button()->outlined()->label('Aksi')
                    ->visible(fn (PklPlacement $record) => !empty($record->presentation_path)),
            ]);
    }
}
