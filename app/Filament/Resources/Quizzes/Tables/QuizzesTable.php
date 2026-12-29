<?php

namespace App\Filament\Resources\Quizzes\Tables;

use App\Models\Quiz;
use App\Support\DeletionImpact;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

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
                    ->label('Terbit')
                    ->disabled(fn (Quiz $record) => ! $record->is_published && ! $record->hasPlacement())
                    ->tooltip(fn (Quiz $record) => $record->hasPlacement() ? null : 'Pilih lesson atau unit dulu supaya siswa bisa membuka kuis ini.'),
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
                self::downloadActions()->iconButton()->tooltip('Unduh PDF'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription(fn (Collection $records) => DeletionImpact::describe($records)),
                ]),
            ])
            ->emptyStateHeading('Belum ada kuis');
    }

    /** Unduhan PDF; dipakai juga di halaman edit kuis. */
    public static function downloadActions(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('downloadQuestions')
                ->label('Lembar soal')
                ->icon(Heroicon::OutlinedDocumentText)
                ->url(fn (Quiz $record) => route('quiz.download', [$record, 'soal'])),
            Action::make('downloadKey')
                ->label('Kunci & pembahasan')
                ->icon(Heroicon::OutlinedKey)
                ->url(fn (Quiz $record) => route('quiz.download', [$record, 'kunci'])),
        ])
            ->label('Unduh PDF')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->button()
            ->color('gray');
    }
}
