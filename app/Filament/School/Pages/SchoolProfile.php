<?php

namespace App\Filament\School\Pages;

use App\Filament\Resources\HR\SchoolCoordinatorResource;
use App\Livewire\BrainChampionRegistration;
use App\Models\Admission;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SchoolProfile extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'data-sekolah';

    protected string $view = 'filament.school.pages.school-profile';

    public string $username = '';
    public string $name = '';
    public string $pic_name = '';
    public string $pic_phone = '';
    public string $email = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    public static function getNavigationLabel(): string
    {
        return 'Data Sekolah & Pendamping';
    }

    public function getTitle(): string
    {
        return 'Edit Data Sekolah & Guru Pendamping';
    }

    public static function canAccess(): bool
    {
        return auth()->check() && auth()->user()->role === 'school';
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $picInfo = SchoolCoordinatorResource::resolvePicInfo($user);

        $this->username = (string) ($user->username ?? '');
        $this->name = (string) ($user->name ?? '');
        $this->pic_name = $picInfo['name'] === '-' ? '' : $picInfo['name'];
        $this->pic_phone = $picInfo['phone'] === '-' ? '' : $picInfo['phone'];
        $this->email = (string) ($user->email ?? '');
    }

    public function save(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'pic_name' => ['required', 'string', 'min:2', 'max:255'],
            'pic_phone' => ['required', 'string', 'min:8', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'new_password' => ['nullable', 'string', 'min:4', 'max:50', 'confirmed'],
        ], [
            'name.required' => 'Nama sekolah wajib diisi.',
            'pic_name.required' => 'Nama Guru Pendamping wajib diisi.',
            'pic_phone.required' => 'No. WA / HP Guru Pendamping wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'new_password.min' => 'Password baru minimal 4 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $cleanName = trim((string) preg_replace('/\s+/', ' ', $validated['name']));
        $cleanPicName = trim((string) $validated['pic_name']);
        $cleanPicPhone = preg_replace('/\s+/', '', trim((string) $validated['pic_phone'])) ?: trim((string) $validated['pic_phone']);
        $cleanEmail = strtolower(trim((string) $validated['email']));

        $oldName = trim((string) $user->name);

        $updates = [
            'name' => $cleanName,
            'pic_name' => $cleanPicName,
            'pic_phone' => $cleanPicPhone,
            'email' => $cleanEmail,
        ];

        if (trim($this->new_password) !== '') {
            $updates['password'] = Hash::make(trim($this->new_password));
        }

        $user->update($updates);

        if ($oldName !== $cleanName) {
            Student::where('school_user_id', $user->id)
                ->where('course_level', BrainChampionRegistration::EVENT_TAG)
                ->update(['school_name' => $cleanName]);

            Admission::where('school_user_id', $user->id)
                ->where('course_level', BrainChampionRegistration::EVENT_TAG)
                ->update([
                    'school_name' => $cleanName,
                    'previous_school' => $cleanName,
                ]);
        }

        $this->name = $cleanName;
        $this->pic_name = $cleanPicName;
        $this->pic_phone = $cleanPicPhone;
        $this->email = $cleanEmail;
        $this->new_password = '';
        $this->new_password_confirmation = '';

        Notification::make()
            ->title('Data sekolah & guru pendamping berhasil disimpan!')
            ->success()
            ->send();
    }
}
