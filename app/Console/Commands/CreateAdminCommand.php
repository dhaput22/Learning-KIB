<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Membuat akun admin pertama di server (pengganti akun contoh dari seeder). */
class CreateAdminCommand extends Command
{
    protected $signature = 'kib:create-admin
        {--name= : Nama admin}
        {--email= : Email untuk login}';

    protected $description = 'Buat akun admin KIB English (password ditanyakan tanpa ditampilkan)';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Nama admin', required: true);
        $email = $this->option('email') ?: text('Email untuk login', required: true);
        $plain = password('Password', required: true, hint: app()->isProduction()
            ? 'Minimal 12 karakter: huruf besar, huruf kecil, angka, dan simbol.'
            : '');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $plain],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', Password::default()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $plain]);
        $user->forceFill(['role' => Role::Admin, 'email_verified_at' => now()])->save();

        $this->components->info("Akun admin {$email} sudah dibuat. Login di ".url('/login'));

        return self::SUCCESS;
    }
}
