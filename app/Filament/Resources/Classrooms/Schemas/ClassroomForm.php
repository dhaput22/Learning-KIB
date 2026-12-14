<?php

namespace App\Filament\Resources\Classrooms\Schemas;

use App\Enums\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClassroomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama kelas')
                            ->placeholder('mis. Beginner A — Sabtu pagi')
                            ->required()
                            ->maxLength(100),
                        Select::make('level_id')
                            ->label('Level')
                            ->relationship('level', 'name', fn ($query) => $query->orderBy('order'))
                            ->preload(),
                        Select::make('guru_id')
                            ->label('Guru')
                            ->relationship('guru', 'name', fn ($query) => $query->whereIn('role', [Role::Guru, Role::Admin]))
                            ->default(fn () => auth()->user()?->isGuru() ? auth()->id() : null)
                            ->preload(),
                        Select::make('students')
                            ->label('Siswa')
                            ->relationship('students', 'name', fn ($query) => $query->where('role', Role::Siswa))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
