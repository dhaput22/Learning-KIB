<?php

namespace App\Filament\Resources\Lessons\Pages;

use App\Filament\Resources\Lessons\LessonResource;
use App\Models\Lesson;
use App\Support\DeletionImpact;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditLesson extends EditRecord
{
    protected static string $resource = LessonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Pratinjau')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn () => route('learn.lesson', $this->getRecord()), shouldOpenInNewTab: true),
            DeleteAction::make()
                ->modalDescription(fn (Lesson $record) => DeletionImpact::describe($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Lesson $lesson */
        $lesson = $this->getRecord();
        $data['content_blocks'] = $lesson->blocksForBuilder();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Lesson $record */
        $record->update(Arr::except($data, 'content_blocks'));
        $record->syncBlocks($data['content_blocks'] ?? []);

        return $record;
    }
}
