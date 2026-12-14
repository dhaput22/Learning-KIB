<?php

namespace App\Filament\Resources\QuizAttempts\Tables;

use App\Models\Classroom;
use App\Models\QuizAttempt;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuizAttemptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'quiz']))
            ->defaultSort('finished_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Siswa')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('quiz.title')
                    ->label('Kuis')
                    ->searchable(),
                TextColumn::make('score')
                    ->label('Nilai')
                    ->badge()
                    ->placeholder('Belum selesai')
                    ->color(fn (QuizAttempt $record) => self::passed($record) ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (QuizAttempt $record) => match (true) {
                        $record->finished_at === null => 'Sedang dikerjakan',
                        self::passed($record) => 'Lulus',
                        default => 'Belum lulus',
                    })
                    ->color('gray'),
                TextColumn::make('finished_at')
                    ->label('Selesai')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('classroom')
                    ->label('Kelas')
                    ->options(fn () => Classroom::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('user.classrooms', fn ($q) => $q->whereKey($data['value']))
                        : $query),
                SelectFilter::make('quiz')
                    ->label('Kuis')
                    ->relationship('quiz', 'title')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('user')
                    ->label('Siswa')
                    ->relationship('user', 'name')
                    ->searchable(),
                TernaryFilter::make('finished')
                    ->label('Status')
                    ->trueLabel('Selesai')
                    ->falseLabel('Sedang dikerjakan')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('finished_at'),
                        false: fn (Builder $q) => $q->whereNull('finished_at'),
                    ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Hapus percobaan'),
                ]),
            ])
            ->emptyStateHeading('Belum ada nilai')
            ->emptyStateDescription('Nilai muncul di sini setelah siswa mengerjakan kuis.');
    }

    private static function passed(QuizAttempt $record): bool
    {
        return $record->score !== null && $record->score >= ($record->quiz?->passing_score ?? 70);
    }
}
