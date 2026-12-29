<?php

namespace App\Filament\Resources\Lessons\Tables;

use App\Support\DeletionImpact;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class LessonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('unit.level')->withCount('blocks'))
            ->defaultSort('order')
            ->reorderable('order')
            ->defaultGroup('unit.title')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul lesson')
                    ->weight('semibold')
                    ->description(fn ($record) => $record->summary ? str($record->summary)->limit(60) : null)
                    ->searchable(),
                TextColumn::make('unit.level.name')
                    ->label('Level')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('blocks_count')
                    ->label('Blok')
                    ->badge()
                    ->color('gray'),
                ToggleColumn::make('is_published')
                    ->label('Terbit'),
                TextColumn::make('updated_at')
                    ->label('Diubah')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('unit')
                    ->relationship('unit', 'title')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_published')
                    ->label('Status')
                    ->trueLabel('Terbit')
                    ->falseLabel('Draf'),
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
            ->emptyStateHeading('Belum ada lesson');
    }
}
