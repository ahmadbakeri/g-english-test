<?php

namespace App\Filament\Tutor\Resources\Evaluations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class EvaluationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\Select::make('student_id')
                    ->label(__('Student'))
                    ->options(function () {
                        return \App\Models\Student::where(fn ($q) => $q->where('student_type', 'internal')->orWhereNull('student_type'))
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->required(),
                \Filament\Forms\Components\Select::make('subject_id')
                    ->label(__('Subject'))
                    ->options(function () {
                        return \App\Models\Subject::orderBy('name')->pluck('name', 'id');
                    })
                    ->searchable()
                    ->required(),
                TextInput::make('score')
                    ->label(__('Score (0-100)'))
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100),
                Textarea::make('notes')
                    ->label(__('Notes/Evaluation'))
                    ->columnSpanFull(),
                DatePicker::make('date')
                    ->label(__('Evaluation Date'))
                    ->default(now())
                    ->required(),
            ]);
    }
}
