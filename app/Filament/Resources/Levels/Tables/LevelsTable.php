<?php

namespace App\Filament\Resources\Levels\Tables;

use App\Support\DeletionImpact;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class LevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['units', 'students']))
            ->defaultSort('order')
            ->reorderable('order')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama level')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('units_count')
                    ->label('Unit')
                    ->badge(),
                TextColumn::make('students_count')
                    ->label('Siswa')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('updated_at')
                    ->label('Diubah')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ->emptyStateHeading('Belum ada level')
            ->emptyStateDescription('Mulai dengan membuat level, misalnya Beginner.');
    }
}
