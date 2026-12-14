<?php

namespace App\Filament\Resources\Units\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('level_id')
                            ->label('Level')
                            ->relationship('level', 'name', fn ($query) => $query->orderBy('order'))
                            ->default(fn () => request()->integer('level') ?: null)
                            ->preload()
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul unit')
                            ->placeholder('mis. Unit 1 — Greetings')
                            ->required()
                            ->maxLength(150),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
