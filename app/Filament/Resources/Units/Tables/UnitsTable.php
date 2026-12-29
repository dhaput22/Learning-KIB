<?php

namespace App\Filament\Resources\Units\Tables;

use App\Support\DeletionImpact;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class UnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('level')->withCount('lessons'))
            ->defaultSort('order')
            ->reorderable('order')
            ->defaultGroup('level.name')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul unit')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('level.name')
                    ->label('Level')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('lessons_count')
                    ->label('Lesson')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->relationship('level', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription(fn (Collection $records) => DeletionImpact::describe($records)),
                ]),
            ])
            ->emptyStateHeading('Belum ada unit');
    }
}
