<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Classrooms\Pages\CreateClassroom;
use App\Filament\Resources\QuizAttempts\Pages\ListQuizAttempts;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Models\Classroom;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StudentsAndClassroomsTest extends TestCase
{
    use RefreshDatabase;

    private Level $level;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);
    }

    private function user(Role $role, array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_guru_can_create_verified_student_account(): void
    {
        $this->actingAs($this->user(Role::Guru));

        Livewire::test(CreateStudent::class)
            ->fillForm([
                'name' => 'Budi',
                'email' => 'budi@example.com',
                'password' => 'rahasia123',
                'level_id' => $this->level->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $budi = User::where('email', 'budi@example.com')->sole();
        $this->assertSame(Role::Siswa, $budi->role);
        $this->assertNotNull($budi->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $budi->password));
    }

    public function test_editing_student_without_password_keeps_old_password(): void
    {
        $this->actingAs($this->user(Role::Guru));
        $siswa = $this->user(Role::Siswa, ['level_id' => $this->level->id]);
        $oldHash = $siswa->password;

        Livewire::test(EditStudent::class, ['record' => $siswa->getRouteKey()])
            ->fillForm(['name' => 'Nama Baru', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $siswa->refresh();
        $this->assertSame('Nama Baru', $siswa->name);
        $this->assertSame($oldHash, $siswa->password);
    }

    public function test_student_list_only_shows_siswa(): void
    {
        $this->actingAs($guru = $this->user(Role::Guru));
        $siswa = $this->user(Role::Siswa);

        Livewire::test(ListStudents::class)
            ->assertCanSeeTableRecords([$siswa])
            ->assertCanNotSeeTableRecords([$guru]);
    }

    public function test_guru_can_create_classroom_with_students(): void
    {
        $this->actingAs($guru = $this->user(Role::Guru));
        $a = $this->user(Role::Siswa);
        $b = $this->user(Role::Siswa);

        Livewire::test(CreateClassroom::class)
            ->assertSchemaStateSet(['guru_id' => $guru->id])
            ->fillForm([
                'name' => 'Beginner A',
                'level_id' => $this->level->id,
                'students' => [$a->id, $b->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $classroom = Classroom::sole();
        $this->assertSame($guru->id, $classroom->guru_id);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $classroom->students()->pluck('users.id')->all());
    }

    public function test_score_recap_can_filter_by_classroom(): void
    {
        $this->actingAs($this->user(Role::Guru));
        $inClass = $this->user(Role::Siswa);
        $other = $this->user(Role::Siswa);
        $classroom = Classroom::create(['name' => 'A']);
        $classroom->students()->attach($inClass);
        $quiz = Quiz::create(['title' => 'Q', 'passing_score' => 70]);

        $mine = QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $inClass->id, 'score' => 80, 'finished_at' => now()]);
        $notMine = QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $other->id, 'score' => 40, 'finished_at' => now()]);

        Livewire::test(ListQuizAttempts::class)
            ->assertCanSeeTableRecords([$mine, $notMine])
            ->filterTable('classroom', $classroom->id)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$notMine]);
    }

    public function test_guru_cannot_open_staff_menu_or_score_create(): void
    {
        $this->actingAs($this->user(Role::Guru));

        $this->get('/admin/staff')->assertForbidden();
        $this->get('/admin/students')->assertOk();
        $this->get('/admin/classrooms')->assertOk();
        $this->get('/admin/quiz-attempts')->assertOk();
    }

    public function test_student_resource_cannot_edit_staff_accounts(): void
    {
        $this->actingAs($this->user(Role::Guru));
        $admin = $this->user(Role::Admin);

        $this->get("/admin/students/{$admin->id}/edit")->assertNotFound();
    }

    public function test_admin_can_create_guru_and_cannot_change_own_role(): void
    {
        $this->actingAs($admin = $this->user(Role::Admin));

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'Bu Sari',
                'email' => 'sari@example.com',
                'role' => 'guru',
                'password' => 'rahasia123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(Role::Guru, User::where('email', 'sari@example.com')->sole()->role);

        Livewire::test(EditStaff::class, ['record' => $admin->getRouteKey()])
            ->assertFormFieldIsDisabled('role')
            ->set('data.role', 'guru')
            ->call('save');

        $this->assertSame(Role::Admin, $admin->fresh()->role);
    }

    public function test_admin_cannot_delete_own_account_from_panel(): void
    {
        $this->actingAs($admin = $this->user(Role::Admin));
        $guru = $this->user(Role::Guru);

        Livewire::test(EditStaff::class, ['record' => $admin->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);

        Livewire::test(EditStaff::class, ['record' => $guru->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelExists($admin);
        $this->assertModelMissing($guru);
    }
}
