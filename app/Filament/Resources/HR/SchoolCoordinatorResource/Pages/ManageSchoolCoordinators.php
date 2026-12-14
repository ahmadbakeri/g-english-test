<?php

namespace App\Filament\Resources\HR\SchoolCoordinatorResource\Pages;

use App\Exports\SchoolCoordinatorExport;
use App\Filament\Resources\HR\SchoolCoordinatorResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Maatwebsite\Excel\Facades\Excel;

class ManageSchoolCoordinators extends ManageRecords
{
    protected static string $resource = SchoolCoordinatorResource::class;

    public function getSubheading(): ?string
    {
        return 'Daftar akun sekolah beserta nama, nomor WhatsApp, dan email Guru Pendamping Brain Champion.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print_all_bc_cards')
                ->label('Cetak Semua Kartu Peserta (2/A4)')
                ->icon('heroicon-o-printer')
                ->color('warning')
                ->url(fn (): string => route('report.brain-champion-cards-all'))
                ->openUrlInNewTab(),
            Action::make('export_excel')
                ->label('Export Excel Kontak (.xlsx)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $filename = 'kontak_guru_pendamping_bc_' . now('Asia/Makassar')->format('Ymd_His') . '.xlsx';
                    return Excel::download(new SchoolCoordinatorExport(), $filename);
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\BrainChampionQuotaWidget::class,
        ];
    }
}
