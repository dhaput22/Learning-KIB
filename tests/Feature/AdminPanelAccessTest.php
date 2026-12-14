<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_new_users_default_to_siswa(): void
    {
        $this->assertSame(Role::Siswa, User::factory()->create()->fresh()->role);
    }

    public function test_siswa_opening_admin_panel_is_sent_to_dashboard(): void
    {
        $this->actingAs($this->userWithRole(Role::Siswa))
            ->get('/admin')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($this->userWithRole(Role::Siswa))
            ->get('/admin/lessons')
            ->assertRedirect(route('dashboard'));
    }

    public function test_guru_and_admin_can_access_admin_panel(): void
    {
        foreach ([Role::Guru, Role::Admin] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get('/admin')
                ->assertOk();
        }
    }

    public function test_staff_are_sent_from_dashboard_to_admin_panel(): void
    {
        foreach ([Role::Guru, Role::Admin] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('dashboard'))
                ->assertRedirect('/admin');
        }

        $this->actingAs($this->userWithRole(Role::Siswa))
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();
        $user->update(['role' => 'admin']);

        $this->assertSame(Role::Siswa, $user->fresh()->role);
    }
}
