<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TutorSalary;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function printTutorSalary($id)
    {
        $salary = TutorSalary::with('tutor')->findOrFail($id);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $pdf = Pdf::loadView('reports.tutor-salary', [
            'salary' => $salary,
            'monthName' => $months[$salary->month]
        ]);

        return $pdf->stream("Slip_Gaji_Tutor_{$salary->tutor->name}_{$months[$salary->month]}_{$salary->year}.pdf");
    }

    public function printStudentPayment($id)
    {
        $payment = \App\Models\StudentPayment::with('student')->findOrFail($id);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $activeMonth = $payment->paid_at ? $payment->paid_at->month : ($payment->due_date ? Carbon::parse($payment->due_date)->month : date('n'));
        $activeYear = $payment->paid_at ? $payment->paid_at->year : ($payment->due_date ? Carbon::parse($payment->due_date)->year : date('Y'));
        
        $monthName = $months[$activeMonth] ?? '';

        $remainingBalance = \App\Models\StudentPayment::where('student_id', $payment->student_id)
            ->where('status', 'unpaid')
            ->sum('amount');

        $picName = \App\Models\Setting::where('key', 'receipt_pic_name')->value('value') ?? auth()->user()?->name ?? 'Admin Keuangan';

        $pdf = Pdf::loadView('reports.student-payment', [
            'payment' => $payment,
            'monthName' => $monthName,
            'remainingBalance' => $remainingBalance,
            'picName' => $picName
        ]);

        return $pdf->stream("Kuitansi_Pembayaran_{$payment->student->name}_{$monthName}_{$activeYear}.pdf");
    }

    public function printCertificate($id)
    {
        $student = \App\Models\Student::findOrFail($id);

        $pdf = Pdf::loadView('reports.certificate', [
            'student' => $student
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("Sertifikat_{$student->name}.pdf");
    }

    public function printEvaluation($id)
    {
        $evaluation = \App\Models\Evaluation::with(['student', 'subject'])->findOrFail($id);

        $pdf = Pdf::loadView('reports.evaluation', [
            'evaluation' => $evaluation
        ]);

        return $pdf->stream("Evaluasi_{$evaluation->student->name}_{$evaluation->subject->name}.pdf");
    }

    public function printBrainChampionCard($studentId)
    {
        $student = \App\Models\Student::findOrFail($studentId);
        $user = auth()->user();

        if (!$user || (!$user->isAdmin() && !($user->role === 'school' && (int) $student->school_user_id === (int) $user->id))) {
            abort(403, 'Unauthorized access to participant card.');
        }

        $code = $student->competition_code ?: $student->nis ?: ('BC-' . $student->id);
        $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
            ->size(120)
            ->margin(1)
            ->generate($code);

        $pdf = Pdf::loadView('reports.brain-champion-card', [
            'student' => $student,
            'qrCodeBase64' => base64_encode((string) $qrSvg),
        ])->setPaper('a5', 'landscape');

        return $pdf->stream("Kartu_Peserta_Brain_Champion_{$code}.pdf");
    }

    public function printAllBrainChampionCards(\Illuminate\Http\Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && $user->role !== 'school')) {
            abort(403, 'Unauthorized access to participant cards.');
        }

        $query = \App\Models\Student::query()
            ->where('student_type', 'external')
            ->where('course_level', \App\Livewire\BrainChampionRegistration::EVENT_TAG);

        $label = 'Semua_Sekolah';
        if ($user->role === 'school') {
            $query->where('school_user_id', $user->id);
            $label = \Illuminate\Support\Str::slug($user->name ?: 'sekolah');
        } elseif ($request->filled('school_user_id')) {
            $schoolUserId = (int) $request->query('school_user_id');
            $query->where('school_user_id', $schoolUserId);
            $school = \App\Models\User::find($schoolUserId);
            $label = \Illuminate\Support\Str::slug($school?->name ?: ('sekolah_' . $schoolUserId));
        }

        $students = $query
            ->orderBy('class_name')
            ->orderByRaw('COALESCE(competition_code, nis) ASC')
            ->get();

        if ($students->isEmpty()) {
            abort(404, 'Belum ada peserta Brain Champion untuk dicetak.');
        }

        $cards = [];
        foreach ($students as $student) {
            $code = $student->competition_code ?: $student->nis ?: ('BC-' . $student->id);
            $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(120)
                ->margin(1)
                ->generate($code);

            $cards[] = [
                'student' => $student,
                'qrCodeBase64' => base64_encode((string) $qrSvg),
            ];
        }

        $pdf = Pdf::loadView('reports.brain-champion-cards-bulk', [
            'cards' => $cards,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("Semua_Kartu_Peserta_BC_{$label}.pdf");
    }

    public function printBrainChampionCertificate($studentId)
    {
        $student = \App\Models\Student::findOrFail($studentId);
        $user = auth()->user();

        if (!$user || (!$user->isAdmin() && !($user->role === 'school' && (int) $student->school_user_id === (int) $user->id))) {
            abort(403, 'Unauthorized access to participant certificate.');
        }

        if (!$user->isAdmin() && !\App\Support\BrainChampionCertificateSettings::isPublished()) {
            abort(403, 'Sertifikat Brain Champion belum dipublish oleh Admin.');
        }

        $code = $student->competition_code ?: $student->nis ?: ('BC-' . $student->id);
        $level = \App\Support\SchoolAgencyClassifier::classifyLevel($student->school_name, $student->education_level, $student->class_name);
        $entries = [[
            'student' => $student,
            'level' => $level,
            'serial' => "No. {$code}/GE-BC27/I/2027",
        ]];

        $pdf = Pdf::loadView('reports.brain-champion-certificate', array_merge([
            'title' => "Sertifikat Brain Champion - {$student->name}",
            'entries' => $entries,
        ], $this->brainChampionCertificateAssets()))->setPaper('a4', 'landscape');

        return $pdf->stream("Sertifikat_Brain_Champion_{$code}.pdf");
    }

    public function printAllBrainChampionCertificates(\Illuminate\Http\Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && $user->role !== 'school')) {
            abort(403, 'Unauthorized access to participant certificates.');
        }

        if (!$user->isAdmin() && !\App\Support\BrainChampionCertificateSettings::isPublished()) {
            abort(403, 'Sertifikat Brain Champion belum dipublish oleh Admin.');
        }

        $query = \App\Models\Student::query()
            ->where('student_type', 'external')
            ->where('course_level', \App\Livewire\BrainChampionRegistration::EVENT_TAG);

        $label = 'Semua_Sekolah';
        if ($user->role === 'school') {
            $query->where('school_user_id', $user->id);
            $label = \Illuminate\Support\Str::slug($user->name ?: 'sekolah');
        } elseif ($request->filled('school_user_id')) {
            $schoolUserId = (int) $request->query('school_user_id');
            $query->where('school_user_id', $schoolUserId);
            $school = \App\Models\User::find($schoolUserId);
            $label = \Illuminate\Support\Str::slug($school?->name ?: ('sekolah_' . $schoolUserId));
        }

        $students = $query
            ->orderBy('class_name')
            ->orderByRaw('COALESCE(competition_code, nis) ASC')
            ->get();

        if ($students->isEmpty()) {
            abort(404, 'Belum ada peserta Brain Champion untuk dicetak sertifikatnya.');
        }

        $entries = [];
        foreach ($students as $student) {
            $code = $student->competition_code ?: $student->nis ?: ('BC-' . $student->id);
            $level = \App\Support\SchoolAgencyClassifier::classifyLevel($student->school_name, $student->education_level, $student->class_name);
            $entries[] = [
                'student' => $student,
                'level' => $level,
                'serial' => "No. {$code}/GE-BC27/I/2027",
            ];
        }

        $pdf = Pdf::loadView('reports.brain-champion-certificate', array_merge([
            'title' => "Semua Sertifikat Brain Champion - {$label}",
            'entries' => $entries,
        ], $this->brainChampionCertificateAssets()))->setPaper('a4', 'landscape');

        return $pdf->stream("Semua_Sertifikat_BC_{$label}.pdf");
    }

    protected function brainChampionCertificateAssets(): array
    {
        $logoLeftPath = public_path('images/logo-genza-education-cert.jpg');
        $logoRightPath = public_path('images/logo-genza-english-cert.jpg');

        $bgSvg = <<<'SVG'
<svg viewBox="0 0 1122 794" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="navyGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#071830"/>
      <stop offset="100%" stop-color="#133a6b"/>
    </linearGradient>
    <linearGradient id="goldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#b88110"/>
      <stop offset="50%" stop-color="#f5c542"/>
      <stop offset="100%" stop-color="#c99116"/>
    </linearGradient>
  </defs>
  <rect width="1122" height="794" fill="#fffdf8"/>
  <g opacity="0.05" stroke="#0a2240" fill="none" stroke-width="1.3">
    <circle cx="561" cy="395" r="185"/>
    <circle cx="561" cy="395" r="225" stroke-dasharray="6 8"/>
    <circle cx="561" cy="395" r="265"/>
  </g>
  <path d="M 0,0 L 66,0 L 42,794 L 0,794 Z" fill="url(#navyGrad)"/>
  <path d="M 66,0 L 76,0 L 52,794 L 42,794 Z" fill="url(#goldGrad)"/>
  <path d="M 0,0 L 210,0 L 0,130 Z" fill="#0a2240"/>
  <path d="M 0,130 L 210,0 L 228,0 L 0,144 Z" fill="url(#goldGrad)"/>
  <path d="M 1122,794 L 915,794 L 1122,665 Z" fill="url(#navyGrad)"/>
  <path d="M 915,794 L 897,794 L 1122,651 L 1122,665 Z" fill="url(#goldGrad)"/>
  <path d="M 960,0 L 1122,0 L 1122,82 Z" fill="#0a2240" opacity="0.08"/>
  <line x1="955" y1="0" x2="1122" y2="85" stroke="#d49b1a" stroke-width="2" opacity="0.55"/>
  <rect x="86" y="24" width="1010" height="746" rx="10" fill="none" stroke="#d49b1a" stroke-width="1.5" opacity="0.65"/>
  <rect x="93" y="31" width="996" height="732" rx="7" fill="none" stroke="#0a2240" stroke-width="0.7" opacity="0.22"/>
</svg>
SVG;

        $sealSvg = <<<'SVG'
<svg viewBox="0 0 140 140" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="sealGold" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#f8d463"/>
      <stop offset="50%" stop-color="#d49b1a"/>
      <stop offset="100%" stop-color="#9e6d08"/>
    </linearGradient>
  </defs>
  <circle cx="70" cy="70" r="62" fill="url(#sealGold)"/>
  <circle cx="70" cy="70" r="54" fill="#0a2240" stroke="#fef3c7" stroke-width="2"/>
  <circle cx="70" cy="70" r="46" fill="none" stroke="#f5c542" stroke-width="1" stroke-dasharray="3 3"/>
  <text x="70" y="54" text-anchor="middle" fill="#f5c542" font-family="Helvetica, Arial, sans-serif" font-size="9" font-weight="bold" letter-spacing="1.5">OFFICIAL</text>
  <text x="70" y="76" text-anchor="middle" fill="#ffffff" font-family="Georgia, serif" font-size="21" font-weight="bold">BC 27</text>
  <text x="70" y="93" text-anchor="middle" fill="#fde68a" font-family="Helvetica, Arial, sans-serif" font-size="7.5" font-weight="bold" letter-spacing="1.2">GENZA ENGLISH</text>
  <text x="70" y="108" text-anchor="middle" fill="#f5c542" font-size="9">* * *</text>
</svg>
SVG;

        return [
            'settings' => \App\Support\BrainChampionCertificateSettings::get(),
            'logoLeftBase64' => is_file($logoLeftPath) ? base64_encode((string) file_get_contents($logoLeftPath)) : '',
            'logoRightBase64' => is_file($logoRightPath) ? base64_encode((string) file_get_contents($logoRightPath)) : '',
            'bgSvgBase64' => base64_encode($bgSvg),
            'sealSvgBase64' => base64_encode($sealSvg),
        ];
    }

    public function printBrainChampionRoster($grade)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Only administrators can print competition roll-call sheets.');
        }

        $allowedGrades = $grade === 'all'
            ? [4, 5, 6, 7, 8, 9]
            : (in_array((int) $grade, [4, 5, 6, 7, 8, 9], true) ? [(int) $grade] : abort(404));

        $rostersByGrade = [];
        foreach ($allowedGrades as $g) {
            $rostersByGrade[$g] = \App\Models\Student::query()
                ->where('course_level', \App\Livewire\BrainChampionRegistration::EVENT_TAG)
                ->where('class_name', "Kelas {$g}")
                ->orderByRaw('COALESCE(competition_code, nis) ASC')
                ->limit(35)
                ->get();
        }

        $pdf = Pdf::loadView('reports.brain-champion-roster', [
            'rostersByGrade' => $rostersByGrade,
            'selectedGrade' => $grade,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("Daftar_Hadir_Brain_Champion_Kelas_{$grade}.pdf");
    }
}
