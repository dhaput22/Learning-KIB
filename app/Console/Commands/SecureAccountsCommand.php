<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

/** Mengganti password bawaan "password" sebelum aplikasi bisa dibuka dari internet. */
class SecureAccountsCommand extends Command
{
    protected $signature = 'kib:secure-accounts {--check : Hanya periksa, tanpa mengubah apa pun}';

    protected $description = 'Ganti password akun yang masih memakai password contoh';

    public function handle(): int
    {
        $weak = $this->accountsWithDefaultPassword();

        if ($weak->isEmpty()) {
            $this->components->info('Aman: tidak ada akun yang memakai password contoh.');

            return self::SUCCESS;
        }

        if ($this->option('check')) {
            $this->components->error('Masih memakai password contoh: '.$weak->pluck('email')->join(', '));

            return self::FAILURE;
        }

        foreach ($weak as $user) {
            $new = password("Password baru untuk {$user->email} (minimal 10 karakter)", required: true);

            if (mb_strlen($new) < 10) {
                $this->components->error('Password minimal 10 karakter. Jalankan perintah ini lagi.');

                return self::FAILURE;
            }

            // Token "ingat saya" dikosongkan supaya sesi lama tidak bisa dipakai lagi.
            $user->forceFill(['password' => $new, 'remember_token' => null])->save();
            $this->components->info("Password {$user->email} sudah diganti.");
        }

        return self::SUCCESS;
    }

    /** @return Collection<int, User> */
    private function accountsWithDefaultPassword(): Collection
    {
        return User::query()->get()
            ->filter(fn (User $user) => Hash::check('password', $user->password))
            ->values();
    }
}
