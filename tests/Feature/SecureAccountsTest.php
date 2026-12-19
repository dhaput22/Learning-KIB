<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecureAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_fails_while_default_password_is_used(): void
    {
        User::factory()->create();

        $this->artisan('kib:secure-accounts', ['--check' => true])->assertFailed();
    }

    public function test_only_default_passwords_are_replaced(): void
    {
        $weak = User::factory()->create(['email' => 'lemah@kib.test']);
        $strong = User::factory()->create(['password' => 'Sudah-Aman-123']);

        $this->artisan('kib:secure-accounts')
            ->expectsQuestion('Password baru untuk lemah@kib.test (minimal 10 karakter)', 'Password-Baru-1')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('Password-Baru-1', $weak->fresh()->password));
        $this->assertTrue(Hash::check('Sudah-Aman-123', $strong->fresh()->password));
        $this->artisan('kib:secure-accounts', ['--check' => true])->assertSuccessful();
    }

    public function test_short_password_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'lemah@kib.test']);

        $this->artisan('kib:secure-accounts')
            ->expectsQuestion('Password baru untuk lemah@kib.test (minimal 10 karakter)', 'pendek')
            ->assertFailed();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
