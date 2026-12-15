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

    protected static function normalizePhoneIntl(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }
        return '+' . $digits;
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

            Action::make('export_google_csv')
                ->label('Export Google Contacts (.csv)')
                ->icon('heroicon-o-user-plus')
                ->color('primary')
                ->action(function () {
                    $rows = (new SchoolCoordinatorExport())->array();
                    $filename = 'kontak_pendamping_bc27_google_' . now('Asia/Makassar')->format('Ymd_His') . '.csv';

                    return response()->streamDownload(function () use ($rows) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, [
                            'Name',
                            'Given Name',
                            'Organization Name',
                            'E-mail 1 - Type',
                            'E-mail 1 - Value',
                            'Phone 1 - Type',
                            'Phone 1 - Value',
                            'Group Membership',
                            'Notes',
                        ]);

                        foreach ($rows as $row) {
                            [, $idSekolah, $namaSekolah, $jenjang, $namaGuru, $hp, $email, $jumlah] = $row;
                            $contactName = "Pendamping Brain Champion 27 - {$namaGuru} - {$namaSekolah}";
                            $intlPhone = self::normalizePhoneIntl((string) $hp);

                            fputcsv($out, [
                                $contactName,
                                $contactName,
                                $namaSekolah,
                                'Work',
                                $email !== '-' ? $email : '',
                                'Mobile',
                                $intlPhone,
                                '* myContacts ::: Pendamping Brain Champion 27',
                                "ID Sekolah: {$idSekolah} | Jenjang: {$jenjang} | Peserta: {$jumlah}",
                            ]);
                        }
                        fclose($out);
                    }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),

            Action::make('export_vcard')
                ->label('Export Kontak HP (.vcf)')
                ->icon('heroicon-o-device-phone-mobile')
                ->color('info')
                ->action(function () {
                    $rows = (new SchoolCoordinatorExport())->array();
                    $filename = 'kontak_pendamping_bc27_' . now('Asia/Makassar')->format('Ymd_His') . '.vcf';

                    $lines = [];
                    foreach ($rows as $row) {
                        [, $idSekolah, $namaSekolah, $jenjang, $namaGuru, $hp, $email, $jumlah] = $row;
                        $contactName = "Pendamping Brain Champion 27 - {$namaGuru} - {$namaSekolah}";
                        $intlPhone = self::normalizePhoneIntl((string) $hp);

                        $lines[] = 'BEGIN:VCARD';
                        $lines[] = 'VERSION:3.0';
                        $lines[] = "FN:{$contactName}";
                        $lines[] = "ORG:{$namaSekolah}";
                        if ($intlPhone !== '') {
                            $lines[] = "TEL;TYPE=CELL:{$intlPhone}";
                        }
                        if ($email !== '-' && $email !== '') {
                            $lines[] = "EMAIL:{$email}";
                        }
                        $lines[] = "NOTE:ID Sekolah: {$idSekolah} | Jenjang: {$jenjang} | Peserta: {$jumlah}";
                        $lines[] = 'END:VCARD';
                    }

                    $content = implode("\r\n", $lines) . "\r\n";

                    return response()->streamDownload(function () use ($content) {
                        echo $content;
                    }, $filename, ['Content-Type' => 'text/vcard; charset=UTF-8']);
                }),

            Action::make('export_excel')
                ->label('Export Excel (.xlsx)')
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
