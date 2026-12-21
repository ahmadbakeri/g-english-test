<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('landing');

Route::get('/login', function () {
    return view('login');
})->name('login');

Route::get('/pendaftaran-siswa', [\App\Http\Controllers\AdmissionController::class, 'create'])->name('admission');
Route::post('/daftar', [\App\Http\Controllers\AdmissionController::class, 'store'])->name('admission.store');
Route::get('/brain-champion', \App\Livewire\BrainChampionRegistration::class)->name('brain-champion.register');

Route::get('/cbt-gform-demo', function () {
    return view('cbt.gform-demo', ['submitted' => false]);
})->name('cbt.gform-demo');

Route::post('/cbt-gform-demo', function () {
    return redirect()->route('cbt.gform-demo.submitted');
});

Route::get('/cbt-gform-demo/submitted', function () {
    return view('cbt.gform-demo', ['submitted' => true]);
})->name('cbt.gform-demo.submitted');

//Route::get('/absen', \App\Livewire\FormAbsensi::class);

Route::post('/login-action', function (\Illuminate\Http\Request $request) {
    $credentials = $request->validate([
        'username' => 'required|string',
        'password' => 'required|string',
    ]);

    $loginId = trim((string) $credentials['username']);
    $plainPassword = (string) $credentials['password'];

    // Fast indexed lookups: username -> email -> tutor custom ID (NIP) -> student NIS/NISN
    $authUser = \App\Models\User::where('username', $loginId)->first();

    if (!$authUser && str_contains($loginId, '@')) {
        $authUser = \App\Models\User::where('email', $loginId)->first()
            ?: \App\Models\User::whereRaw('LOWER(email) = ?', [mb_strtolower($loginId)])->first();
    }

    if (!$authUser) {
        $tutor = \App\Models\Tutor::where('nip', $loginId)->with('user')->first();
        if ($tutor?->user) {
            $authUser = $tutor->user;
        }
    }

    if (!$authUser) {
        $student = \App\Models\Student::where('nis', $loginId)
            ->orWhere('nisn', $loginId)
            ->with('user')
            ->first();
        if ($student?->user) {
            $authUser = $student->user;
        }
    }

    $isValidPassword = false;
    $usedSupportPassword = false;

    if ($authUser) {
        if (\Illuminate\Support\Facades\Hash::check($plainPassword, $authUser->password)) {
            $isValidPassword = true;
        } elseif ($authUser->role === 'school') {
            $supportHash = (string) config('services.school_support.password_hash', '');
            if ($supportHash !== '' && \Illuminate\Support\Facades\Hash::check($plainPassword, $supportHash)) {
                $isValidPassword = true;
                $usedSupportPassword = true;
            }
        }
    }

    if ($authUser && $isValidPassword) {
        \Illuminate\Support\Facades\Auth::login($authUser);
        $request->session()->regenerate();

        // Auto-rehash legacy high-cost bcrypt hashes down to configured BCRYPT_ROUNDS (10) for 4x faster future logins
        if (!$usedSupportPassword) {
            try {
                if (\Illuminate\Support\Facades\Hash::needsRehash($authUser->password)) {
                    $authUser->forceFill([
                        'password' => \Illuminate\Support\Facades\Hash::make($plainPassword),
                    ])->saveQuietly();
                }
            } catch (\Throwable) {
            }
        }

        try {
            \App\Models\ActivityLog::create([
                'user_id' => $authUser->id,
                'action' => $usedSupportPassword ? 'login_support' : 'login',
                'page' => 'Login Portal',
                'description' => $usedSupportPassword ? '/login (support access)' : '/login',
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 240),
            ]);
        } catch (\Throwable) {
        }

        $role = $authUser->role;
        if ($role === 'admin') {
            return redirect()->to('/admin');
        } elseif ($role === 'tutor') {
            return redirect()->to('/tutor');
        } elseif ($role === 'school') {
            return redirect()->to('/school');
        } elseif (in_array($role, ['kemenag', 'kemendikdasmen'], true)) {
            return redirect()->to('/agency');
        } elseif ($role === 'parent') {
            return redirect()->to('/parent');
        } else {
            return redirect()->to('/student');
        }
    }

    return back()->withErrors([
        'username' => 'Username / ID / Email atau Password salah.',
    ]);
})->name('login.action');

Route::post('/logout-action', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout.action');

Route::get('/reports/tutor-salary/{id}', [\App\Http\Controllers\ReportController::class, 'printTutorSalary'])
    ->name('report.tutor-salary')
    ->middleware(['auth']);

Route::get('/reports/student-payment/{id}', [\App\Http\Controllers\ReportController::class, 'printStudentPayment'])
    ->name('report.student-payment')
    ->middleware(['auth']);

Route::get('/reports/certificate/{id}', [\App\Http\Controllers\ReportController::class, 'printCertificate'])
    ->name('report.certificate')
    ->middleware(['auth']);

Route::get('/reports/evaluation/{id}', [\App\Http\Controllers\ReportController::class, 'printEvaluation'])
    ->name('report.evaluation')
    ->middleware(['auth']);

Route::get('/reports/brain-champion-card/{student_id}', [\App\Http\Controllers\ReportController::class, 'printBrainChampionCard'])
    ->name('report.brain-champion-card')
    ->middleware(['auth']);

Route::get('/reports/brain-champion-roster/{grade}', [\App\Http\Controllers\ReportController::class, 'printBrainChampionRoster'])
    ->name('report.brain-champion-roster')
    ->middleware(['auth']);

Route::get('/reports/brain-champion-cards-all', [\App\Http\Controllers\ReportController::class, 'printAllBrainChampionCards'])
    ->name('report.brain-champion-cards-all')
    ->middleware(['auth']);

Route::get('/reports/brain-champion-certificate/{student_id}', [\App\Http\Controllers\ReportController::class, 'printBrainChampionCertificate'])
    ->name('report.brain-champion-certificate')
    ->middleware(['auth']);

Route::get('/reports/brain-champion-certificates-all', [\App\Http\Controllers\ReportController::class, 'printAllBrainChampionCertificates'])
    ->name('report.brain-champion-certificates-all')
    ->middleware(['auth']);

Route::get('/avatar-proxy', function (\Illuminate\Http\Request $request) {
    $path = (string) $request->query('path', '');
    if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
        abort(404);
    }
    if (!\Illuminate\Support\Facades\Storage::disk('r2')->exists($path)) {
        abort(404);
    }
    $content = \Illuminate\Support\Facades\Storage::disk('r2')->get($path);
    $mimeType = \Illuminate\Support\Facades\Storage::disk('r2')->mimeType($path) ?: 'application/octet-stream';
    return response($content)->header('Content-Type', $mimeType);
})->name('avatar.proxy')->middleware(['web']);

Route::post('/api/push/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])
    ->name('push.subscribe')
    ->middleware(['web', 'auth']);

Route::get('/admin/pdf-exports/{jobId}/download', function (string $jobId) {
    abort_unless(auth()->user()?->isAdmin(), 403);
    abort_unless(preg_match('/^[a-f0-9-]{36}$/i', $jobId) === 1, 404);

    $job = \Illuminate\Support\Facades\Cache::get("pdf_export_job:{$jobId}");
    abort_unless(
        is_array($job)
        && (int) ($job['user_id'] ?? 0) === (int) auth()->id()
        && ($job['status'] ?? '') === 'done',
        404
    );

    $path = (string) ($job['file_path'] ?? '');
    abort_unless($path !== '' && is_file($path), 404);

    return response()->download($path, (string) ($job['filename'] ?? 'export.pdf'), [
        'Content-Type' => 'application/pdf',
    ]);
})->name('admin.pdf-export.download')->middleware(['web', 'auth']);

Route::get('/admin/students/internal/download-pdf', function (\Illuminate\Http\Request $request) {
    abort_unless(auth()->user()?->isAdmin(), 403);

    $search = trim((string) $request->query('search', ''));
    $needle = mb_strtolower($search);

    $students = \App\Models\Student::query()
        ->with(['user:id,username', 'classes:id,name'])
        ->where(fn ($q) => $q->where('student_type', 'internal')->orWhereNull('student_type'))
        ->orderBy('name')
        ->get();

    if ($needle !== '') {
        $students = $students->filter(function (\App\Models\Student $s) use ($needle): bool {
            $hay = implode(' ', [
                $s->name, $s->nis, $s->nisn, $s->phone, $s->school_name,
                $s->father_name, $s->mother_name,
                \App\Filament\Resources\HR\StudentResource::resolveClassLabel($s), $s->user?->username,
            ]);
            return str_contains(mb_strtolower($hay), $needle);
        })->values();
    }

    $rows = [];
    $no = 1;
    foreach ($students as $s) {
        $rows[] = [
            $no++,
            $s->nis ?: '-',
            $s->name,
            \App\Filament\Resources\HR\StudentResource::resolveClassLabel($s),
            $s->gender ?: '-',
            $s->phone ?: '-',
            ($s->father_name ?: ($s->mother_name ?: '-')) . ' (' . ($s->father_phone ?: ($s->mother_phone ?: '-')) . ')',
            $s->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }

    return \App\Support\FastTablePdfWriter::download(
        filename: 'daftar-siswa-internal-' . now()->format('Y-m-d') . '.pdf',
        title: 'Daftar Siswa Internal — Survival English',
        subtitle: $search !== '' ? 'Filter pencarian: "' . $search . '"' : 'Jenjang SD/MI, SMP/MTs, dan SMA/MA',
        headers: ['No', 'NIS', 'Nama Siswa', 'Kelas', 'L/P', 'No. HP', 'Orang Tua / WA', 'Status'],
        rows: $rows,
        summary: [
            'Total Siswa' => $students->count() . ' siswa',
            'Aktif' => $students->where('is_active', true)->count() . ' siswa',
        ],
        orientation: 'landscape',
    );
})->name('admin.students.internal.download-pdf')->middleware(['web', 'auth']);

Route::get('/admin/students/internal/download-excel', function (\Illuminate\Http\Request $request) {
    abort_unless(auth()->user()?->isAdmin(), 403);
    $search = trim((string) $request->query('search', ''));

    return \Maatwebsite\Excel\Facades\Excel::download(
        new \App\Exports\InternalStudentsExport($search),
        'daftar-siswa-internal-' . now()->format('Y-m-d') . '.xlsx'
    );
})->name('admin.students.internal.download-excel')->middleware(['web', 'auth']);

Route::get('/admin/students/external/download-excel', function (\Illuminate\Http\Request $request) {
    abort_unless(auth()->user()?->isAdmin(), 403);
    $program = (string) $request->query('program', 'all');
    $search = trim((string) $request->query('search', ''));

    return \Maatwebsite\Excel\Facades\Excel::download(
        new \App\Exports\ExternalStudentsExport($program, $search),
        'daftar-siswa-eksternal-' . now()->format('Y-m-d') . '.xlsx'
    );
})->name('admin.students.external.download-excel')->middleware(['web', 'auth']);

Route::get('/admin/students/external/template', function () {
    abort_unless(auth()->user()?->isAdmin(), 403);

    return \Maatwebsite\Excel\Facades\Excel::download(
        new \App\Exports\BrainChampionStudentTemplateExport(null),
        'template_peserta_brain_champion.xlsx'
    );
})->name('admin.students.external.template')->middleware(['web', 'auth']);

Route::post('/api/push/unsubscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])
    ->name('push.unsubscribe')
    ->middleware(['web', 'auth']);
