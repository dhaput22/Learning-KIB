<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Levels\Pages\EditLevel;
use App\Filament\Resources\Levels\Pages\ListLevels;
use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Dialog hapus harus menyebutkan data lain yang ikut hilang. */
class DeletionImpactTest extends TestCase
{
    use RefreshDatabase;

    private Level $level;

    private Unit $unit;

    private Lesson $lesson;

    private Quiz $quiz;

    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');

        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();
        $this->actingAs($guru);

        $this->level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);
        $this->unit = Unit::create(['level_id' => $this->level->id, 'title' => 'Greetings']);
        $this->lesson = Lesson::create(['unit_id' => $this->unit->id, 'title' => 'Hello', 'is_published' => true]);
        Lesson::create(['unit_id' => $this->unit->id, 'title' => 'Goodbye']);

        $siswa = $this->siswa = User::factory()->create(['level_id' => $this->level->id]);
        $this->lesson->progress()->create(['user_id' => $siswa->id, 'completed_at' => now()]);

        $this->quiz = Quiz::create(['title' => 'Q', 'passing_score' => 50, 'is_published' => true, 'lesson_id' => $this->lesson->id]);
        $this->quiz->questions()->create(['type' => 'true_false', 'prompt' => 'Yes?', 'answer' => ['value' => true], 'order' => 1]);
        $this->quiz->attempts()->create(['user_id' => $siswa->id, 'score' => 100, 'finished_at' => now()]);
    }

    public function test_level_dialog_lists_units_lessons_and_students(): void
    {
        Livewire::test(EditLevel::class, ['record' => $this->level->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee([
                '1 unit, 2 lesson, progres belajar 1 siswa',
                '1 siswa menjadi tanpa level',
                '1 kuis tidak lagi tampil untuk siswa',
                'tidak bisa dibatalkan',
            ]);
    }

    public function test_unit_dialog_lists_lessons(): void
    {
        Livewire::test(EditUnit::class, ['record' => $this->unit->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee(['2 lesson, progres belajar 1 siswa', '1 kuis tidak lagi tampil untuk siswa']);
    }

    public function test_lesson_dialog_lists_progress_and_quizzes(): void
    {
        Livewire::test(EditLesson::class, ['record' => $this->lesson->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee(['progres belajar 1 siswa', '1 kuis tidak lagi tampil untuk siswa']);
    }

    public function test_lesson_dialog_ignores_quizzes_that_stay_visible_through_their_unit(): void
    {
        $this->quiz->update(['unit_id' => $this->unit->id]);

        Livewire::test(EditLesson::class, ['record' => $this->lesson->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee('progres belajar 1 siswa')
            ->assertMountedActionModalDontSee('tidak lagi tampil');
    }

    public function test_quiz_dialog_lists_attempts(): void
    {
        Livewire::test(EditQuiz::class, ['record' => $this->quiz->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee('1 soal, 1 percobaan siswa beserta nilainya');
    }

    public function test_bulk_dialog_adds_up_all_selected_records(): void
    {
        $other = Level::create(['name' => 'Advanced', 'slug' => 'advanced']);
        Unit::create(['level_id' => $other->id, 'title' => 'Debate']);

        Livewire::test(ListLevels::class)
            ->selectTableRecords([$this->level->id, $other->id])
            ->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertMountedActionModalSee('2 unit, 2 lesson');
    }

    public function test_student_dialog_lists_progress_and_scores(): void
    {
        Livewire::test(EditStudent::class, ['record' => $this->siswa->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee([
                'progres 1 lesson, 1 percobaan kuis beserta nilainya',
                'tidak bisa dibatalkan',
            ]);
    }

    public function test_student_bulk_dialog_adds_up_all_selected_students(): void
    {
        $other = User::factory()->create(['level_id' => $this->level->id]);
        $this->lesson->progress()->create(['user_id' => $other->id, 'completed_at' => now()]);
        $this->quiz->attempts()->create(['user_id' => $other->id, 'score' => 0, 'finished_at' => now()]);
        $this->quiz->attempts()->create(['user_id' => $other->id, 'score' => 100, 'finished_at' => now()]);

        Livewire::test(ListStudents::class)
            ->selectTableRecords([$this->siswa->id, $other->id])
            ->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertMountedActionModalSee('progres 2 lesson, 3 percobaan kuis beserta nilainya');
    }

    public function test_student_dialog_says_so_when_there_is_no_progress_yet(): void
    {
        $baru = User::factory()->create();

        Livewire::test(EditStudent::class, ['record' => $baru->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee('Tidak ada data lain yang ikut terhapus.');
    }

    public function test_dialog_says_so_when_nothing_else_is_deleted(): void
    {
        $empty = Level::create(['name' => 'Empty', 'slug' => 'empty']);

        Livewire::test(EditLevel::class, ['record' => $empty->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee('Tidak ada data lain yang ikut terhapus.');
    }
}
