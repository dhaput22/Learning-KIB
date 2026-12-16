<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Level;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_creates_levels_only_and_can_run_twice(): void
    {
        $this->app['env'] = 'production';

        $seeder = $this->app->make(DatabaseSeeder::class)->setContainer($this->app);
        $seeder->run();
        $seeder->run();

        $this->assertSame(3, Level::count());
        $this->assertSame(0, User::count());
    }

    public function test_seeding_again_keeps_level_changes_made_by_admin(): void
    {
        $this->app['env'] = 'production';
        $seeder = $this->app->make(DatabaseSeeder::class)->setContainer($this->app);

        $seeder->run();
        Level::where('slug', 'beginner')->update(['description' => 'Diubah admin']);
        $seeder->run();

        $this->assertSame('Diubah admin', Level::where('slug', 'beginner')->value('description'));
    }

    public function test_create_admin_command_makes_verified_admin(): void
    {
        $this->artisan('kib:create-admin', ['--name' => 'Admin Baru', '--email' => 'admin@kib.example'])
            ->expectsQuestion('Password', 'Rahasia-KIB-2026!')
            ->assertSuccessful();

        $user = User::where('email', 'admin@kib.example')->firstOrFail();
        $this->assertSame(Role::Admin, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Rahasia-KIB-2026!', $user->password));
    }

    public function test_create_admin_command_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'admin@kib.example']);

        $this->artisan('kib:create-admin', ['--name' => 'Admin', '--email' => 'admin@kib.example'])
            ->expectsQuestion('Password', 'Rahasia-KIB-2026!')
            ->assertFailed();
    }
}
