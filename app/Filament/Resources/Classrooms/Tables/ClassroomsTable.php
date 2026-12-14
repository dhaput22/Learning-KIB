<?php

namespace App\Filament\Resources\Classrooms\Tables;

use App\Filament\Resources\QuizAttempts\QuizAttemptResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClassroomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['level', 'guru'])->withCount('students'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama kelas')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('level.name')
                    ->label('Level')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('guru.name')
                    ->label('Guru')
                    ->placeholder('—'),
                TextColumn::make('students_count')
                    ->label('Siswa')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                Filter::make('mine')
                    ->label('Kelas saya')
                    ->query(fn ($query) => $query->where('guru_id', auth()->id())),
                SelectFilter::make('level')
                    ->relationship('level', 'name')
                    ->preload(),
            ])
            ->recordActions([
                Action::make('scores')
                    ->label('Nilai')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->color('gray')
                    ->url(fn ($record) => QuizAttemptResource::getUrl('index', [
                        'filters' => ['classroom' => ['value' => $record->id]],
                    ])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada kelas');
    }
}
