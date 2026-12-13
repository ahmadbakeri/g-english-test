<?php

namespace App\Filament\Resources\HR;

use App\Filament\Resources\HR\SchoolCoordinatorResource\Pages\ManageSchoolCoordinators;
use App\Livewire\BrainChampionRegistration;
use App\Models\Admission;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SchoolCoordinatorResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-phone';
    protected static ?string $slug = 'h-r/school-coordinators';

    public static function getNavigationLabel(): string
    {
        return 'Guru Pendamping BC';
    }

    public static function getModelLabel(): string
    {
        return 'Guru Pendamping';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Data Guru Pendamping Brain Champion';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Student Management');
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('role', 'school')
            ->orderBy('username')
            ->orderBy('name');
    }

    public static function resolvePicInfo(User $record): array
    {
        $picName = trim((string) ($record->pic_name ?? ''));
        $picPhone = trim((string) ($record->pic_phone ?? ''));

        if ($picName === '' || $picPhone === '') {
            $note = Admission::query()
                ->where('course_level', BrainChampionRegistration::EVENT_TAG)
                ->where('school_user_id', $record->id)
                ->where('notes', 'like', '%Pendamping:%')
                ->latest('id')
                ->value('notes');

            if ($note && preg_match('/Pendamping:\s*(.+?)\s*\(([^)]+)\)/u', (string) $note, $m)) {
                if ($picName === '') {
                    $picName = trim($m[1]);
                }
                if ($picPhone === '') {
                    $picPhone = trim($m[2]);
                }
            }
        }

        return [
            'name' => $picName !== '' ? $picName : '-',
            'phone' => $picPhone !== '' ? $picPhone : '-',
        ];
    }

    public static function formatWaUrl(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        return "https://wa.me/{$digits}";
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Forms\Components\TextInput::make('username')
                ->label('ID Akun Sekolah')
                ->disabled(),
            Forms\Components\TextInput::make('name')
                ->label('Nama Sekolah')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('pic_name')
                ->label('Nama Guru Pendamping')
                ->maxLength(255),
            Forms\Components\TextInput::make('pic_phone')
                ->label('No. WA / HP Pendamping')
                ->tel()
                ->maxLength(30),
            Forms\Components\TextInput::make('email')
                ->label('Email Sekolah / Pendamping')
                ->email()
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('username')
                    ->label('ID Sekolah')
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Sekolah')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pic_name')
                    ->label('Guru Pendamping')
                    ->getStateUsing(fn (User $record): string => self::resolvePicInfo($record)['name'])
                    ->searchable(['pic_name'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('pic_phone')
                    ->label('No. WA Pendamping')
                    ->getStateUsing(fn (User $record): string => self::resolvePicInfo($record)['phone'])
                    ->badge()
                    ->color('success')
                    ->copyable()
                    ->url(fn (User $record): ?string => self::formatWaUrl(self::resolvePicInfo($record)['phone']), shouldOpenInNewTab: true)
                    ->searchable(['pic_phone']),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('bc_count')
                    ->label('Peserta BC')
                    ->getStateUsing(fn (User $record): int => Student::where('school_user_id', $record->id)
                        ->where('student_type', 'external')
                        ->where('course_level', BrainChampionRegistration::EVENT_TAG)
                        ->count())
                    ->badge()
                    ->color('info')
                    ->suffix(' Siswa')
                    ->alignCenter(),
            ])
            ->recordActions([
                \Filament\Actions\Action::make('print_cards')
                    ->label('Cetak Kartu (2/A4)')
                    ->icon('heroicon-o-printer')
                    ->color('warning')
                    ->button()
                    ->size('sm')
                    ->url(fn (User $record): string => route('report.brain-champion-cards-all', ['school_user_id' => $record->id]))
                    ->openUrlInNewTab(),
                EditAction::make()
                    ->label('Edit')
                    ->button()
                    ->size('sm')
                    ->slideOver()
                    ->modalWidth('2xl'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchoolCoordinators::route('/'),
        ];
    }
}
