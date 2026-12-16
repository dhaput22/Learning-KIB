<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Satu halaman login (/login) untuk admin, guru, dan siswa. */
class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    /** @return array<string, string> */
    private function inertiaHeaders(): array
    {
        return [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        ];
    }

    private function login(User $user, array $headers = [])
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password'], $headers);
    }

    public function test_filament_login_page_is_removed(): void
    {
        $this->get('/admin/login')->assertNotFound();
    }

    public function test_guest_opening_admin_panel_is_sent_to_general_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/lessons')->assertRedirect(route('login'));
    }

    public function test_admin_and_guru_go_to_admin_panel_after_login(): void
    {
        foreach ([Role::Admin, Role::Guru] as $role) {
            $this->login($this->user($role))->assertRedirect(url('/admin'));
            $this->post('/logout');
        }
    }

    public function test_inertia_login_loads_admin_panel_as_full_page(): void
    {
        $this->login($this->user(Role::Guru), $this->inertiaHeaders())
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url('/admin'));
    }

    public function test_staff_return_to_the_admin_page_they_wanted(): void
    {
        $this->get('/admin/lessons')->assertRedirect(route('login'));

        $this->login($this->user(Role::Guru))->assertRedirect(url('/admin/lessons'));
    }

    public function test_staff_are_not_sent_to_student_pages_after_login(): void
    {
        $this->get('/belajar')->assertRedirect(route('login'));

        $this->login($this->user(Role::Admin))->assertRedirect(url('/admin'));
    }

    public function test_student_goes_to_dashboard_or_intended_student_page(): void
    {
        $this->login($this->user(Role::Siswa))->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $this->get('/belajar')->assertRedirect(route('login'));
        $this->login($this->user(Role::Siswa))->assertRedirect(url('/belajar'));
    }

    public function test_student_is_never_sent_to_admin_panel_after_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));

        $this->login($this->user(Role::Siswa))->assertRedirect(route('dashboard'));
    }

    public function test_external_intended_url_is_ignored(): void
    {
        $this->withSession(['url.intended' => 'https://evil.example.com/phish'])
            ->login($this->user(Role::Siswa))
            ->assertRedirect(route('dashboard'));
    }

    public function test_student_logout_returns_to_login_page(): void
    {
        $this->actingAs($this->user(Role::Siswa))
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_panel_logout_returns_to_login_page(): void
    {
        $this->actingAs($this->user(Role::Admin))
            ->post('/admin/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
