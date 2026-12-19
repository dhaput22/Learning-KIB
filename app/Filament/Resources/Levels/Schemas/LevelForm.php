<?php

namespace App\Filament\Resources\Levels\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        // Slug tidak ditampilkan: dibuat otomatis dari nama saat level dibuat (lihat Level::booted).
                        TextInput::make('name')
                            ->label('Nama level')
                            ->placeholder('mis. Beginner')
                            ->required()
                            ->maxLength(100)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
