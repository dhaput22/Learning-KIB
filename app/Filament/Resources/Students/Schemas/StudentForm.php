<?php

namespace App\Filament\Resources\Students\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Akun siswa')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama lengkap')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique('users', 'email', ignoreRecord: true),
                        self::passwordField(),
                    ]),
                Section::make('Belajar')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('level_id')
                            ->label('Level')
                            ->relationship('level', 'name', fn ($query) => $query->orderBy('order'))
                            ->helperText('Siswa hanya melihat materi di level ini.')
                            ->preload()
                            ->required(),
                        Select::make('classrooms')
                            ->label('Kelas')
                            ->relationship('classrooms', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ]),
            ]);
    }

    public static function passwordField(): TextInput
    {
        return TextInput::make('password')
            ->label('Password')
            ->password()
            ->revealable()
            ->minLength(8)
            ->maxLength(255)
            ->required(fn (string $operation) => $operation === 'create')
            ->dehydrated(fn (?string $state) => filled($state))
            ->helperText(fn (string $operation) => $operation === 'edit'
                ? 'Kosongkan jika tidak ingin mengganti password.'
                : 'Minimal 8 karakter. Berikan ke siswa untuk login pertama.');
    }
}
