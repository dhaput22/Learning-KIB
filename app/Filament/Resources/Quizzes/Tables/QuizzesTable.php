<?php

namespace App\Filament\Resources\Quizzes\Tables;

use App\Models\Quiz;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class QuizzesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['lesson', 'unit'])
                ->withCount(['questions', 'attempts'])
                ->withAvg(['attempts' => fn ($q) => $q->whereNotNull('finished_at')], 'score'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul kuis')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('placement')
                    ->label('Untuk')
                    ->state(fn (Quiz $record) => $record->lesson->title ?? ($record->unit ? 'Unit: '.$record->unit->title : '—'))
                    ->color('gray'),
                TextColumn::make('questions_count')
                    ->label('Soal')
                    ->badge(),
                TextColumn::make('attempts_count')
                    ->label('Dikerjakan')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('attempts_avg_score')
                    ->label('Rata-rata')
                    ->numeric(decimalPlaces: 0)
                    ->placeholder('—'),
                ToggleColumn::make('is_published')
                    ->label('Terbit'),
            ])
            ->filters([
                SelectFilter::make('unit')
                    ->relationship('unit', 'title')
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
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada kuis');
    }
}
