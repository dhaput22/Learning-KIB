<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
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

    /** Setelah login lewat halaman React (Inertia), panel admin harus dimuat penuh, bukan jadi pop-up. */
    public function test_inertia_visit_to_dashboard_forces_full_page_load_of_admin_panel(): void
    {
        $this->actingAs($this->userWithRole(Role::Guru))
            ->get(route('dashboard'), [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            ])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/admin'));
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();
        $user->update(['role' => 'admin']);

        $this->assertSame(Role::Siswa, $user->fresh()->role);
    }
}
