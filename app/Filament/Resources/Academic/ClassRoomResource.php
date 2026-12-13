<?php

namespace App\Filament\Resources\Academic;

use App\Filament\Resources\Academic\ClassRoomResource\Pages;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\Subject;
use App\Models\Tutor;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClassRoomResource extends Resource
{
    protected static ?string $model = ClassRoom::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';
    public static function getNavigationLabel(): string { return __('Class Rooms'); }
    public static function getModelLabel(): string { return __('Class Rooms'); }
    public static function getPluralModelLabel(): string { return __('Class Rooms'); }
    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }
    public static function getNavigationSort(): ?int
    {
        return 3;
    }
    protected static ?string $slug = 'class-rooms';

    public static function canCreate(): bool
    {
        return auth()->user()->isAdmin();
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()->isAdmin();
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return auth()->user()->isAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['academicYear', 'subject', 'tutor', 'schedules.tutor']);

        if (auth()->user()->isTutor() && auth()->user()->tutor) {
            $query->where('is_active', true);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            \Filament\Schemas\Components\Section::make(__('Class Room Data'))
                ->description('Konfigurasi nama rombongan belajar, tahun akademik, mata pelajaran, wali kelas, dan kuota kursi.')
                ->icon('heroicon-o-building-library')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label(__('Class Name'))
                        ->required(),
                    Forms\Components\Select::make('academic_year_id')
                        ->label(__('Academic Year'))
                        ->options(AcademicYear::pluck('name', 'id'))
                        ->searchable(),
                    Forms\Components\Select::make('subject_id')
                        ->label(__('Subject'))
                        ->translateLabel()
                        ->options(Subject::pluck('name', 'id'))
                        ->searchable(),
                    Forms\Components\Select::make('tutor_id')
                        ->label(__('Homeroom Teacher (Optional)'))
                        ->options(Tutor::where('is_active', true)->pluck('name', 'id'))
                        ->searchable(),
                    Forms\Components\TextInput::make('capacity')
                        ->label(__('Capacity'))
                        ->numeric()
                        ->suffix('Siswa')
                        ->default(20),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('Active'))
                        ->default(true),
                ])->columns(3),

            \Filament\Schemas\Components\Section::make('Jadwal Kelas & Rolling Guru')
                ->description('Atur rolling tutor pengajar per hari (misal: Selasa Hana, Rabu Bakeri, Sabtu Icshan). Tambahkan 1 blok per guru beserta hari & jam mengajarnya.')
                ->icon('heroicon-o-calendar-days')
                ->schema([
                    Forms\Components\Repeater::make('schedules')
                        ->label('')
                        ->relationship()
                        ->schema([
                            Forms\Components\Select::make('tutor_id')
                                ->label('Guru / Tutor Pengajar')
                                ->options(Tutor::where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            Forms\Components\Repeater::make('schedule_items')
                                ->label('Hari & Jam Mengajar')
                                ->schema([
                                    Forms\Components\Select::make('day')
                                        ->label(__('Day'))
                                        ->options([
                                            'Monday' => 'Senin (Monday)',
                                            'Tuesday' => 'Selasa (Tuesday)',
                                            'Wednesday' => 'Rabu (Wednesday)',
                                            'Thursday' => 'Kamis (Thursday)',
                                            'Friday' => 'Jumat (Friday)',
                                            'Saturday' => 'Sabtu (Saturday)',
                                            'Sunday' => 'Minggu (Sunday)',
                                        ])->required(),
                                    Forms\Components\TimePicker::make('start_time')
                                        ->label(__('Start Time'))
                                        ->translateLabel()
                                        ->required(),
                                    Forms\Components\TimePicker::make('end_time')
                                        ->label(__('End Time'))
                                        ->translateLabel()
                                        ->required(),
                                ])->columns(3)
                                ->addActionLabel('Tambah Hari / Jam')
                                ->defaultItems(1)
                                ->columnSpanFull(),
                        ])
                        ->addActionLabel('Tambah Guru Rolling')
                        ->defaultItems(0)
                        ->collapsible(),
                ]),

            \Filament\Schemas\Components\Section::make('Daftar Siswa (Bisa Lintas Kelas / Multi-Jenjang)')
                ->description('Satu kelas (misal Survival English) dapat diisi siswa dari berbagai tingkatan kelas sekaligus (misal Kelas 4, 5, dan 6).')
                ->icon('heroicon-o-user-group')
                ->schema([
                    Forms\Components\Select::make('students')
                        ->label(__('Student'))
                        ->multiple()
                        ->relationship(
                            name: 'students',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn (Builder $query) => $query
                                ->where(fn (Builder $q) => $q->where('student_type', 'internal')->orWhereNull('student_type'))
                                ->orderBy('name')
                        )
                        ->getOptionLabelFromRecordUsing(function (\App\Models\Student $record): string {
                            $parts = array_filter([
                                $record->class_name,
                                $record->education_level,
                                $record->school_name,
                            ]);
                            $meta = count($parts) > 0 ? ' (' . implode(' • ', $parts) . ')' : '';
                            return "{$record->name}{$meta}";
                        })
                        ->preload()
                        ->searchable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordAction('edit')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Class Name'))
                    ->weight('bold')
                    ->description(fn (ClassRoom $record): string => ($record->academicYear?->name ?? '-') . ' • ' . ($record->tutor?->name ?? 'Tanpa Wali Kelas'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label(__('Subject'))
                    ->translateLabel()
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('students_count')
                    ->label(__('Student'))
                    ->counts('students')
                    ->badge()
                    ->color('success')
                    ->suffix(' Siswa'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('academicYear.name')
                    ->label(__('Academic Year'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('tutor.name')
                    ->label(__('Homeroom Teacher'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('rolling_schedules')
                    ->label('Jadwal & Guru Rolling')
                    ->getStateUsing(function (ClassRoom $record): string {
                        $dayMap = [
                            'Monday' => 'Senin',
                            'Tuesday' => 'Selasa',
                            'Wednesday' => 'Rabu',
                            'Thursday' => 'Kamis',
                            'Friday' => 'Jumat',
                            'Saturday' => 'Sabtu',
                            'Sunday' => 'Minggu',
                        ];
                        $chunks = [];
                        foreach ($record->schedules as $sched) {
                            $tutorName = $sched->tutor?->name ?? 'Tanpa Guru';
                            $days = collect($sched->schedule_items ?? [])
                                ->map(fn ($item) => $dayMap[$item['day'] ?? ''] ?? ($item['day'] ?? ''))
                                ->filter()
                                ->implode('/');
                            $chunks[] = $days !== '' ? "{$days}: {$tutorName}" : $tutorName;
                        }
                        return count($chunks) > 0 ? implode(' | ', $chunks) : '-';
                    })
                    ->wrap(),
                Tables\Columns\TextColumn::make('capacity')
                    ->label(__('Capacity'))
                    ->numeric()
                    ->suffix(' Kursi')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                \Filament\Actions\EditAction::make()
                    ->button()
                    ->size('sm'),
                \Filament\Actions\ActionGroup::make([
                    \Filament\Actions\ViewAction::make(),
                    \Filament\Actions\DeleteAction::make(),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray')
                    ->tooltip('Aksi'),
            ])
        ->bulkActions([
            \Filament\Actions\BulkActionGroup::make([
                \Filament\Actions\DeleteBulkAction::make(),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClassRooms::route('/'),
        ];
    }
}
