<?php

namespace App\Exports;

use App\Livewire\BrainChampionRegistration;
use App\Models\Admission;
use App\Models\Student;
use App\Models\User;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SchoolCoordinatorExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    public function headings(): array
    {
        return [
            'No',
            'ID Sekolah',
            'Nama Sekolah',
            'Jenjang',
            'Nama Guru Pendamping',
            'No. WA / HP Pendamping',
            'Email Sekolah / Pendamping',
            'Jumlah Peserta BC',
        ];
    }

    public function array(): array
    {
        $schools = User::where('role', 'school')
            ->orderBy('username')
            ->orderBy('name')
            ->get();

        $studentsBySchool = Student::query()
            ->where('student_type', 'external')
            ->where('course_level', BrainChampionRegistration::EVENT_TAG)
            ->get(['school_user_id', 'education_level', 'class_name'])
            ->groupBy('school_user_id');

        $notesBySchool = Admission::query()
            ->where('course_level', BrainChampionRegistration::EVENT_TAG)
            ->whereNotNull('school_user_id')
            ->where('notes', 'like', '%Pendamping:%')
            ->latest('id')
            ->get(['school_user_id', 'notes'])
            ->unique('school_user_id')
            ->keyBy('school_user_id');

        $rows = [];
        $no = 1;

        foreach ($schools as $school) {
            $picName = trim((string) ($school->pic_name ?? ''));
            $picPhone = trim((string) ($school->pic_phone ?? ''));

            if (($picName === '' || $picPhone === '') && isset($notesBySchool[$school->id])) {
                $note = (string) $notesBySchool[$school->id]->notes;
                if (preg_match('/Pendamping:\s*(.+?)\s*\(([^)]+)\)/u', $note, $m)) {
                    if ($picName === '') {
                        $picName = trim($m[1]);
                    }
                    if ($picPhone === '') {
                        $picPhone = trim($m[2]);
                    }
                }
            }

            $schoolStudents = $studentsBySchool->get($school->id, collect());
            $firstStudent = $schoolStudents->first();
            $level = '-';
            if ($firstStudent) {
                $edu = strtoupper((string) $firstStudent->education_level);
                $level = in_array($edu, ['SMP', 'MTS'], true) || preg_match('/Kelas\s*[789]/i', (string) $firstStudent->class_name)
                    ? 'SMP/MTs'
                    : 'SD/MI';
            } else {
                $upperName = strtoupper((string) $school->name);
                $level = (str_contains($upperName, 'SMP') || str_contains($upperName, 'MTS')) ? 'SMP/MTs' : 'SD/MI';
            }

            $rows[] = [
                $no++,
                $school->username ?: '-',
                $school->name ?: '-',
                $level,
                $picName !== '' ? $picName : '-',
                $picPhone !== '' ? $picPhone : '-',
                $school->email ?: '-',
                $schoolStudents->count(),
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0A4282']],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 14,
            'C' => 32,
            'D' => 12,
            'E' => 28,
            'F' => 22,
            'G' => 34,
            'H' => 18,
        ];
    }
}
