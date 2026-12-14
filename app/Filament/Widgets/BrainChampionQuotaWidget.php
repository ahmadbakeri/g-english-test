<?php

namespace App\Filament\Widgets;

use App\Livewire\BrainChampionRegistration;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BrainChampionQuotaWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Monitor Kuota G-English Brain Champion';

    protected ?string $description = 'Status kuota real-time maksimal 35 peserta per tingkatan kelas (SD/MI & SMP/MTs).';

    protected int | array | null $columns = 3;

    public static function canView(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    protected function getStats(): array
    {
        $bcStudents = Student::query()
            ->select(['class_name', 'school_name'])
            ->where('student_type', 'external')
            ->where('course_level', BrainChampionRegistration::EVENT_TAG)
            ->get();

        $stats = [];
        $max = BrainChampionRegistration::MAX_QUOTA_PER_GRADE;

        foreach ([4, 5, 6, 7, 8, 9] as $grade) {
            $classLabel = "Kelas {$grade}";
            $level = $grade <= 6 ? 'SD/MI' : 'SMP/MTs';

            $rows = $bcStudents->filter(fn ($row) => trim((string) $row->class_name) === $classLabel);
            $used = $rows->count();
            $remaining = max(0, $max - $used);
            $schoolCount = $rows
                ->map(fn ($row) => BrainChampionRegistration::normalizeSchoolName((string) $row->school_name))
                ->filter()
                ->unique()
                ->count();

            $isFull = $remaining === 0;
            $isWarning = !$isFull && $used >= 28;

            $color = $isFull ? 'danger' : ($isWarning ? 'warning' : 'success');
            $statClass = $isFull ? 'stat-card stat-rose' : ($isWarning ? 'stat-card stat-amber' : 'stat-card stat-emerald');

            $stats[] = Stat::make(
                "{$classLabel} ({$level})",
                $isFull ? "PENUH ({$used}/{$max})" : "{$used} / {$max} Peserta"
            )
                ->description($isFull
                    ? "Kuota penuh • {$schoolCount} sekolah terdaftar"
                    : "Sisa {$remaining} kursi • {$schoolCount} sekolah terdaftar")
                ->descriptionIcon($isFull ? 'heroicon-m-x-circle' : 'heroicon-m-user-group')
                ->icon('heroicon-o-trophy')
                ->color($color)
                ->extraAttributes(['class' => $statClass]);
        }

        return $stats;
    }
}
