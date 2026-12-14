<?php

namespace App\Filament\Resources\Students\Pages;

use App\Enums\Role;
use App\Filament\Resources\Students\StudentResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Akun dibuat oleh guru/admin, jadi langsung dianggap terverifikasi.
        $user = new User($data);
        $user->forceFill([
            'role' => Role::Siswa,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
