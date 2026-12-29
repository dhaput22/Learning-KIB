<?php

namespace App\Filament\Resources\Students\Tables;

use App\Support\DeletionImpact;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['level', 'classrooms'])
                ->withCount(['lessonProgress as lessons_done_count' => fn ($q) => $q->whereNotNull('completed_at')])
                ->withAvg(['quizAttempts' => fn ($q) => $q->whereNotNull('finished_at')], 'score'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight('semibold')
                    ->description(fn ($record) => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('level.name')
                    ->label('Level')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('classrooms.name')
                    ->label('Kelas')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('lessons_done_count')
                    ->label('Lesson selesai')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('quiz_attempts_avg_score')
                    ->label('Rata-rata kuis')
                    ->numeric(decimalPlaces: 0)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->relationship('level', 'name')
                    ->preload(),
                SelectFilter::make('classrooms')
                    ->label('Kelas')
                    ->relationship('classrooms', 'name')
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
            ->emptyStateHeading('Belum ada siswa');
    }
}
