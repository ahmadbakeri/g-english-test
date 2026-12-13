<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_number',
        'nisn',
        'competition_code',
        'student_type',
        'school_user_id',
        'name',
        'email',
        'phone',
        'level',
        'birth_date',
        'address',
        'previous_school',
        'mother_name',
        'mother_phone',
        'mother_email',
        'mother_job',
        'father_name',
        'father_phone',
        'father_email',
        'father_job',
        'status',
        'tuition_fee',
        'registration_fee',
        'has_discount',
        'total_fee',
        'payment_method',
        'amount_paid',
        'notes',
        'parent_name',
        'parent_phone',
        'birth_place',
        'gender',
        'religion',
        'social_media',
        'education_level',
        'course_level',
        'class_name',
        'school_name',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->registration_number)) {
                $latest = static::latest('id')->first();
                $nextId = $latest ? $latest->id + 1 : 1;
                $model->registration_number = 'REG-' . date('Y') . '-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            }
            if (empty($model->student_type)) {
                $model->student_type = 'internal';
            }
        });

        static::saved(function (self $model) {
            if ($model->status === 'approved' && ($model->student_type ?? 'internal') !== 'external') {
                $model->ensureInternalStudentCreated();
            }
        });
    }

    public function ensureInternalStudentCreated(): ?Student
    {
        if ($this->status !== 'approved' || ($this->student_type ?? 'internal') === 'external') {
            return null;
        }

        $cleanName = trim((string) $this->name);
        if ($cleanName === '') {
            return null;
        }

        $existingQuery = Student::withTrashed()
            ->where(fn ($q) => $q->where('student_type', 'internal')->orWhereNull('student_type'))
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($cleanName)]);

        if (!empty($this->nisn)) {
            $existingQuery->orWhere('nisn', trim((string) $this->nisn));
        }

        $existing = $existingQuery->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            if ($existing->student_type !== 'internal') {
                $existing->update(['student_type' => 'internal', 'is_active' => true]);
            }
            return $existing;
        }

        $maxNum = Student::withTrashed()
            ->where('nis', 'like', 'GES%')
            ->pluck('nis')
            ->map(fn ($nis) => preg_match('/^GES(\d+)$/', (string) $nis, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        $nextNumber = $maxNum >= 481101 ? $maxNum + 1 : 481101;
        do {
            $newNis = 'GES' . $nextNumber;
            $nextNumber++;
        } while (Student::withTrashed()->where('nis', $newNis)->exists());

        return Student::create([
            'name' => $cleanName,
            'nis' => $newNis,
            'nisn' => $this->nisn ?: null,
            'student_type' => 'internal',
            'gender' => $this->gender ?: 'L',
            'birth_date' => $this->birth_date,
            'birth_place' => $this->birth_place,
            'religion' => $this->religion,
            'address' => $this->address,
            'phone' => $this->phone,
            'social_media' => $this->social_media,
            'parent_name' => $this->parent_name ?: ($this->mother_name ?: $this->father_name),
            'parent_phone' => $this->parent_phone ?: ($this->mother_phone ?: $this->father_phone),
            'mother_name' => $this->mother_name,
            'mother_phone' => $this->mother_phone,
            'mother_email' => $this->mother_email,
            'mother_job' => $this->mother_job,
            'father_name' => $this->father_name,
            'father_phone' => $this->father_phone,
            'father_email' => $this->father_email,
            'father_job' => $this->father_job,
            'education_level' => $this->education_level,
            'course_level' => $this->course_level,
            'class_name' => $this->class_name,
            'school_name' => $this->school_name ?: $this->previous_school,
            'is_active' => true,
        ]);
    }
}
