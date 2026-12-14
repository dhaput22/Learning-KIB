<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Enums\Role;
use App\Filament\Resources\Staff\StaffResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill(Arr::except($data, 'role'));

        // Peran sendiri tidak boleh diubah (mencegah admin terakhir terkunci).
        if (isset($data['role']) && ! $record->is(auth()->user())) {
            $record->forceFill(['role' => Role::from($data['role']) === Role::Admin ? Role::Admin : Role::Guru]);
        }

        $record->save();

        return $record;
    }
}
