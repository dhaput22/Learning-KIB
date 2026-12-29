<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pesan dari framework (validasi, email, halaman error) tampil dalam bahasa Indonesia. */
class IndonesianTextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('id');
    }

    /** @return array<string, array{string}> */
    public static function languageFiles(): array
    {
        return ['auth' => ['auth'], 'pagination' => ['pagination'], 'passwords' => ['passwords'], 'validation' => ['validation']];
    }

    #[DataProvider('languageFiles')]
    public function test_every_framework_message_is_translated(string $file): void
    {
        $english = Arr::except(Arr::dot(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php")), [
            'attributes',
            'custom.attribute-name.rule-name',
        ]);

        foreach ($english as $key => $text) {
            $indonesian = trans("{$file}.{$key}", [], 'id');

            $this->assertNotSame($text, $indonesian, "{$file}.{$key} belum diterjemahkan");

            preg_match_all('/:[a-z]+/', $text, $placeholders);
            foreach (array_unique($placeholders[0]) as $placeholder) {
                $this->assertStringContainsStringIgnoringCase($placeholder, $indonesian, "{$file}.{$key} kehilangan {$placeholder}");
            }
        }
    }

    public function test_login_and_validation_errors_are_indonesian(): void
    {
        $this->post(route('login.store'), ['email' => 'tidak-ada@example.com', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->post(route('register.store'), ['name' => '', 'email' => 'bukan-email', 'password' => ''])
            ->assertSessionHasErrors([
                'name' => 'Nama wajib diisi.',
                'email' => 'Email harus berupa alamat email yang valid.',
                'password' => 'Password wajib diisi.',
            ]);
    }

    public function test_account_emails_are_indonesian(): void
    {
        $user = User::factory()->create();

        $reset = (new ResetPassword('token'))->toMail($user);
        $this->assertSame('Ganti password akunmu', $reset->subject);
        $verify = (new VerifyEmail)->toMail($user);
        $this->assertSame('Verifikasi alamat email', $verify->subject);

        foreach ([$reset, $verify] as $mail) {
            $html = (string) $mail->render();

            foreach (['Hello', 'Regards', 'You are receiving', 'Please click', 'having trouble', 'rights reserved', 'no further action'] as $english) {
                $this->assertStringNotContainsString($english, $html);
            }
        }
    }

    public function test_error_pages_are_indonesian_and_keep_their_status(): void
    {
        config(['app.debug' => false]);

        foreach ([
            403 => 'Kamu tidak punya akses',
            404 => 'Halaman tidak ditemukan',
            419 => 'Halaman sudah kedaluwarsa',
            429 => 'Terlalu banyak permintaan',
            500 => 'Ada masalah di server',
            503 => 'Sedang dalam perbaikan',
        ] as $status => $title) {
            Route::get("tes-error-{$status}", fn () => abort($status));

            $this->get("tes-error-{$status}")->assertStatus($status)->assertSee($title);
        }
    }

    public function test_throttled_form_goes_back_with_a_message(): void
    {
        Route::post('tes-batas', fn () => 'ok')->middleware(['web', 'throttle:1,1']);
        $visit = fn () => $this->from('/login')->post('tes-batas', [], ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest']);

        $visit()->assertOk();
        $visit()
            ->assertStatus(303)
            ->assertRedirect('/login')
            ->assertInertiaFlash('toast.type', 'error');
    }

    public function test_throttled_page_visit_is_not_redirected_in_a_loop(): void
    {
        Route::get('tes-batas', fn () => 'ok')->middleware(['web', 'throttle:1,1']);

        $this->get('tes-batas')->assertOk();
        $this->get('tes-batas', ['X-Inertia' => 'true'])->assertTooManyRequests();
    }
}
