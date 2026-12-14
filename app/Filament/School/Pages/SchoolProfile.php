<?php

namespace App\Filament\School\Pages;

use App\Filament\Resources\HR\SchoolCoordinatorResource;
use App\Livewire\BrainChampionRegistration;
use App\Models\Admission;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SchoolProfile extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'data-sekolah';

    protected string $view = 'filament.school.pages.school-profile';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return 'Data Sekolah & Pendamping';
    }

    public function getTitle(): string
    {
        return 'Data Sekolah & Guru Pendamping';
    }

    public function getSubheading(): ?string
    {
        return 'Perbarui identitas sekolah, kontak Guru Pendamping, email, atau password login sekolah.';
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

        $this->form->fill([
            'username' => (string) ($user->username ?? ''),
            'name' => (string) ($user->name ?? ''),
            'pic_name' => $picInfo['name'] === '-' ? '' : $picInfo['name'],
            'pic_phone' => $picInfo['phone'] === '-' ? '' : $picInfo['phone'],
            'email' => (string) ($user->email ?? ''),
            'new_password' => '',
            'new_password_confirmation' => '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Sekolah & Guru Pendamping')
                    ->description('Data ini digunakan pada kartu peserta, daftar delegasi, dan kontak panitia Brain Champion.')
                    ->icon('heroicon-o-building-office-2')
                    ->columns(2)
                    ->schema([
                        TextInput::make('username')
                            ->label('ID Akun Sekolah')
                            ->prefixIcon('heroicon-o-identification')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('ID login sekolah bersifat tetap dan tidak dapat diubah.'),
                        TextInput::make('name')
                            ->label('Nama Sekolah')
                            ->prefixIcon('heroicon-o-academic-cap')
                            ->placeholder('Contoh: SDN 1 Tanjung')
                            ->required()
                            ->minLength(3)
                            ->maxLength(255)
                            ->helperText('Perubahan nama sekolah otomatis diperbarui pada seluruh data peserta BC sekolah Anda.'),
                        TextInput::make('pic_name')
                            ->label('Nama Guru Pendamping')
                            ->prefixIcon('heroicon-o-user')
                            ->placeholder('Contoh: Ibu Rina Marlina, S.Pd.')
                            ->required()
                            ->minLength(2)
                            ->maxLength(255),
                        TextInput::make('pic_phone')
                            ->label('No. WA / HP Guru Pendamping')
                            ->prefixIcon('heroicon-o-phone')
                            ->tel()
                            ->placeholder('Contoh: 081234567890')
                            ->required()
                            ->minLength(8)
                            ->maxLength(30),
                        TextInput::make('email')
                            ->label('Email Sekolah / Pendamping')
                            ->prefixIcon('heroicon-o-envelope')
                            ->email()
                            ->placeholder('Contoh: koordinator@sekolah.sch.id')
                            ->required()
                            ->maxLength(255)
                            ->rule(fn () => Rule::unique('users', 'email')->ignore(Auth::id()))
                            ->columnSpanFull(),
                    ]),

                Section::make('Keamanan Akun (Ganti Password / PIN)')
                    ->description('Kosongkan kedua kolom di bawah jika tidak ingin mengganti password login sekolah.')
                    ->icon('heroicon-o-lock-closed')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextInput::make('new_password')
                            ->label('Password / PIN Baru (Opsional)')
                            ->password()
                            ->revealable()
                            ->minLength(4)
                            ->maxLength(50)
                            ->placeholder('Minimal 4 karakter')
                            ->same('new_password_confirmation')
                            ->validationMessages([
                                'same' => 'Password baru dan konfirmasi password tidak cocok.',
                            ]),
                        TextInput::make('new_password_confirmation')
                            ->label('Ulangi Password / PIN Baru')
                            ->password()
                            ->revealable()
                            ->maxLength(50)
                            ->placeholder('Ketik ulang password baru')
                            ->requiredWith('new_password')
                            ->validationMessages([
                                'required_with' => 'Mohon ketik ulang password baru untuk konfirmasi.',
                            ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $this->form->getState();

        $cleanName = trim((string) preg_replace('/\s+/', ' ', (string) ($data['name'] ?? '')));
        $cleanPicName = trim((string) ($data['pic_name'] ?? ''));
        $cleanPicPhone = preg_replace('/\s+/', '', trim((string) ($data['pic_phone'] ?? ''))) ?: trim((string) ($data['pic_phone'] ?? ''));
        $cleanEmail = strtolower(trim((string) ($data['email'] ?? '')));
        $newPassword = trim((string) ($data['new_password'] ?? ''));

        $oldName = trim((string) $user->name);

        $updates = [
            'name' => $cleanName,
            'pic_name' => $cleanPicName,
            'pic_phone' => $cleanPicPhone,
            'email' => $cleanEmail,
        ];

        if ($newPassword !== '') {
            $updates['password'] = Hash::make($newPassword);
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

        $this->form->fill([
            'username' => (string) ($user->username ?? ''),
            'name' => $cleanName,
            'pic_name' => $cleanPicName,
            'pic_phone' => $cleanPicPhone,
            'email' => $cleanEmail,
            'new_password' => '',
            'new_password_confirmation' => '',
        ]);

        Notification::make()
            ->title('Data sekolah & guru pendamping berhasil disimpan!')
            ->success()
            ->send();
    }
}
