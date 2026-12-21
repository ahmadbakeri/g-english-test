<?php

namespace App\Filament\Resources\HR;

use App\Filament\Resources\HR\ExternalStudentResource\Pages\ListExternalStudents;
use App\Models\Student;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExternalStudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-trophy';
    protected static ?string $slug = 'h-r/external-students';

    public static function getNavigationLabel(): string
    {
        return __('External Students');
    }

    public static function getModelLabel(): string
    {
        return __('External Student');
    }

    public static function getPluralModelLabel(): string
    {
        return __('External Students');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Student Management');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Forms\Components\Hidden::make('student_type')
                ->default('external'),
            Forms\Components\TextInput::make('name')
                ->label('Nama Lengkap Siswa')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('nisn')
                ->label('NISN (10 Digit)')
                ->maxLength(20),
            Forms\Components\Select::make('course_level')
                ->label('Program / Event')
                ->options([
                    \App\Livewire\BrainChampionRegistration::EVENT_TAG => 'G-English Brain Champion',
                    'Try Out Bahasa Inggris' => 'Try Out Bahasa Inggris',
                    'Placement Test Sekolah' => 'Placement Test Sekolah',
                    'Kemitraan Sekolah' => 'Kemitraan Sekolah',
                    'English Proficiency Test' => 'English Proficiency Test',
                    'Eksternal Umum' => 'Eksternal Umum',
                ])
                ->default(\App\Livewire\BrainChampionRegistration::EVENT_TAG)
                ->required(),
            Forms\Components\Select::make('education_level')
                ->label('Jenjang')
                ->options([
                    'Internal' => 'Peserta Internal',
                    'SD' => 'SD',
                    'MI' => 'MI',
                    'SMP' => 'SMP',
                    'MTs' => 'MTs',
                ])
                ->default('SD')
                ->required(),
            Forms\Components\TextInput::make('school_name')
                ->label('Asal Sekolah')
                ->placeholder('Contoh: SDN 1 Tanjung / MIN 1 Tabalong')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('class_name')
                ->label('Kelas')
                ->options([
                    'Kelas 1' => 'Kelas 1',
                    'Kelas 2' => 'Kelas 2',
                    'Kelas 3' => 'Kelas 3',
                    'Kelas 4' => 'Kelas 4',
                    'Kelas 5' => 'Kelas 5',
                    'Kelas 6' => 'Kelas 6',
                    'Kelas 7' => 'Kelas 7',
                    'Kelas 8' => 'Kelas 8',
                    'Kelas 9' => 'Kelas 9',
                ])
                ->default('Kelas 4')
                ->required(),
            Forms\Components\Select::make('gender')
                ->label('Jenis Kelamin')
                ->options([
                    'L' => 'Laki-laki (L)',
                    'P' => 'Perempuan (P)',
                ])
                ->default('L')
                ->required(),
            Forms\Components\TextInput::make('phone')
                ->label('No. HP Siswa')
                ->tel()
                ->maxLength(30),
            Forms\Components\TextInput::make('parent_name')
                ->label('Nama Orang Tua / Wali')
                ->maxLength(255),
            Forms\Components\TextInput::make('parent_phone')
                ->label('No. HP / WA Orang Tua')
                ->tel()
                ->maxLength(30),
            Forms\Components\TextInput::make('nis')
                ->label('Kode Peserta / NIS (Opsional — otomatis dibuat jika kosong)')
                ->unique(ignoreRecord: true)
                ->maxLength(30),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultGroup('school_name')
            ->defaultSort('class_name')
            ->groups([
                Tables\Grouping\Group::make('school_name')
                    ->label('Sekolah')
                    ->getTitleFromRecordUsing(function (Student $record): string {
                        $school = trim((string) $record->school_name) ?: 'Tanpa Sekolah';
                        $level = \App\Support\SchoolAgencyClassifier::classifyLevel($record->school_name, $record->education_level, $record->class_name);
                        return "[{$level}] {$school}";
                    })
                    ->collapsible(),
                Tables\Grouping\Group::make('class_name')
                    ->label('Kelas')
                    ->getTitleFromRecordUsing(fn (Student $record): string => StudentResource::resolveClassLabel($record))
                    ->collapsible(),
            ])
            ->defaultGroup('school_name')
            ->collapsedGroupsByDefault()
            ->groupingSettingsInDropdownOnDesktop()
            ->recordAction('edit')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->weight('bold')
                    ->color('primary')
                    ->description(function (Student $record): string {
                        $code = $record->competition_code ?: ($record->nis ?: '-');
                        $nisn = $record->nisn ? "NISN {$record->nisn}" : '-';
                        return "{$code} • {$nisn} • " . ($record->gender ?: '-');
                    })
                    ->searchable(['name', 'nis', 'nisn', 'competition_code', 'school_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('school_name')
                    ->label(__('School Name'))
                    ->placeholder('-')
                    ->limit(28)
                    ->searchable(),
                Tables\Columns\TextColumn::make('class_name')
                    ->label(__('Class'))
                    ->badge()
                    ->color('warning')
                    ->getStateUsing(fn (Student $record): string => StudentResource::resolveClassLabel($record)),
                Tables\Columns\TextColumn::make('parent_phone')
                    ->label('Orang Tua / WA')
                    ->getStateUsing(fn (Student $record): string => $record->parent_name ?: ($record->father_name ?: ($record->mother_name ?: '-')))
                    ->description(fn (Student $record): ?string => $record->parent_phone ?: ($record->phone ?: null))
                    ->limit(22),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('school_name')
                    ->label('Sekolah')
                    ->options(fn (): array => Student::query()
                        ->where('student_type', 'external')
                        ->whereNotNull('school_name')
                        ->where('school_name', '!=', '')
                        ->distinct()
                        ->orderBy('school_name')
                        ->pluck('school_name', 'school_name')
                        ->all())
                    ->searchable(),
                Tables\Filters\SelectFilter::make('class_name')
                    ->label(__('Class'))
                    ->options([
                        'Kelas 4' => 'Kelas 4',
                        'Kelas 5' => 'Kelas 5',
                        'Kelas 6' => 'Kelas 6',
                        'Kelas 7' => 'Kelas 7',
                        'Kelas 8' => 'Kelas 8',
                        'Kelas 9' => 'Kelas 9',
                    ]),
                Tables\Filters\SelectFilter::make('gender')
                    ->label(__('Gender'))
                    ->options([
                        'L' => __('Male'),
                        'P' => __('Female'),
                    ]),
            ])
            ->actions([
                \Filament\Actions\EditAction::make()
                    ->button()
                    ->size('sm')
                    ->slideOver()
                    ->modalWidth('4xl'),
                \Filament\Actions\ActionGroup::make([
                    \Filament\Actions\Action::make('brain_champion_card')
                        ->label('Cetak Kartu Peserta')
                        ->icon('heroicon-o-identification')
                        ->color('warning')
                        ->url(fn (Student $record): string => route('report.brain-champion-card', $record->id))
                        ->openUrlInNewTab(),
                    \Filament\Actions\Action::make('resend_school_credentials')
                        ->label('Kirim Ulang Akun Sekolah (Email)')
                        ->icon('heroicon-o-envelope')
                        ->color('info')
                        ->form(function (Student $record): array {
                            $schoolUser = $record->school_user_id ? \App\Models\User::find($record->school_user_id) : null;
                            return [
                                Forms\Components\TextInput::make('email')
                                    ->label('Email Tujuan Koordinator Sekolah')
                                    ->email()
                                    ->default($schoolUser?->email)
                                    ->required(),
                                Forms\Components\TextInput::make('new_password')
                                    ->label('Password / PIN Baru')
                                    ->default(\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(6)))
                                    ->required(),
                            ];
                        })
                        ->action(function (Student $record, array $data): void {
                            $schoolUser = $record->school_user_id
                                ? \App\Models\User::find($record->school_user_id)
                                : \App\Models\User::where('role', 'school')->where('name', $record->school_name)->first();

                            if (!$schoolUser) {
                                $schoolUser = \App\Models\User::create([
                                    'username' => $record->parent_phone ?: ('SCH' . rand(10000, 99999)),
                                    'name' => $record->school_name ?: 'Sekolah Peserta',
                                    'email' => strtolower(trim((string) $data['email'])),
                                    'password' => \Illuminate\Support\Facades\Hash::make($data['new_password']),
                                    'role' => 'school',
                                ]);
                                $record->update(['school_user_id' => $schoolUser->id]);
                            } else {
                                $schoolUser->update([
                                    'email' => strtolower(trim((string) $data['email'])),
                                    'password' => \Illuminate\Support\Facades\Hash::make($data['new_password']),
                                ]);
                            }

                            $participants = Student::where('school_user_id', $schoolUser->id)
                                ->where('course_level', 'G-English Brain Champion')
                                ->get()
                                ->map(fn (Student $s) => [
                                    'competition_code' => $s->competition_code ?: $s->nis,
                                    'nisn' => $s->nisn,
                                    'name' => $s->name,
                                    'class_name' => $s->class_name,
                                    'gender' => $s->gender,
                                ])
                                ->toArray();

                            \Illuminate\Support\Facades\Mail::to($schoolUser->email)->queue(
                                new \App\Mail\SchoolAccountCredentialsMail(
                                    schoolName: $schoolUser->name,
                                    coordinatorName: $record->parent_name ?: 'Koordinator Sekolah',
                                    loginUrl: url('/login'),
                                    username: (string) $schoolUser->username,
                                    plainPassword: (string) $data['new_password'],
                                    participants: $participants,
                                )
                            );

                            \Filament\Notifications\Notification::make()
                                ->title("Email akun sekolah berhasil dikirim ke {$schoolUser->email}")
                                ->success()
                                ->send();
                        }),
                    \Filament\Actions\DeleteAction::make(),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray'),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('student_type', 'external')
            ->with(['user', 'schoolUser']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExternalStudents::route('/'),
        ];
    }
}
