<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Enums\Role;
use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = new User(Arr::except($data, 'role'));
        $user->forceFill([
            'role' => Role::from($data['role']) === Role::Admin ? Role::Admin : Role::Guru,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
