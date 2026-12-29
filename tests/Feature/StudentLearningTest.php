<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Unit;
use App\Models\User;
use App\Support\LessonContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentLearningTest extends TestCase
{
    use RefreshDatabase;

    private Level $level;

    private Unit $unit;

    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);
        $this->unit = Unit::create(['level_id' => $this->level->id, 'title' => 'Greetings']);
        $this->siswa = User::factory()->create(['level_id' => $this->level->id]);
    }

    private function lesson(array $attrs = []): Lesson
    {
        return Lesson::create(['unit_id' => $this->unit->id, 'title' => 'Hello', 'is_published' => true, ...$attrs]);
    }

    public function test_dashboard_shows_next_lesson_and_progress(): void
    {
        $first = $this->lesson(['title' => 'First']);
        $second = $this->lesson(['title' => 'Second']);
        $this->lesson(['title' => 'Draft', 'is_published' => false]);
        $this->siswa->lessonProgress()->create(['lesson_id' => $first->id, 'completed_at' => now()]);

        $this->actingAs($this->siswa)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('next_lesson.id', $second->id)
                ->where('stats.lessons_total', 2)
                ->where('stats.lessons_done', 1));
    }

    public function test_student_without_level_sees_empty_state(): void
    {
        $this->siswa->update(['level_id' => null]);

        $this->actingAs($this->siswa)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('level', null)->where('next_lesson', null));
    }

    public function test_student_cannot_open_other_levels_or_drafts(): void
    {
        $otherLevel = Level::create(['name' => 'Advanced', 'slug' => 'advanced']);
        $otherUnit = Unit::create(['level_id' => $otherLevel->id, 'title' => 'Other']);
        $otherLesson = Lesson::create(['unit_id' => $otherUnit->id, 'title' => 'X', 'is_published' => true]);
        $draft = $this->lesson(['is_published' => false]);

        $this->actingAs($this->siswa);
        $this->get(route('learn.unit', $otherUnit))->assertNotFound();
        $this->get(route('learn.lesson', $otherLesson))->assertNotFound();
        $this->get(route('learn.lesson', $draft))->assertNotFound();
        $this->post(route('learn.complete', $draft))->assertNotFound();
        $this->get(route('learn.lesson', $this->lesson()))->assertOk();
    }

    public function test_guru_can_preview_drafts_without_saving_progress(): void
    {
        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();
        $draft = $this->lesson(['is_published' => false]);

        $this->actingAs($guru)->get(route('learn.lesson', $draft))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('preview', true));

        $this->post(route('learn.complete', $draft));
        $this->assertDatabaseCount('lesson_progress', 0);
    }

    public function test_completing_lesson_is_saved_once(): void
    {
        $lesson = $this->lesson();
        $this->actingAs($this->siswa);

        $this->post(route('learn.complete', $lesson))->assertRedirect();
        $this->post(route('learn.complete', $lesson))->assertRedirect();

        $this->assertDatabaseCount('lesson_progress', 1);
    }

    public function test_lesson_blocks_are_sanitized_and_videos_embedded(): void
    {
        $lesson = $this->lesson();
        $lesson->syncBlocks([
            ['type' => 'text', 'data' => ['body' => '<p onclick="x()">Hi<script>alert(1)</script></p><a href="javascript:alert(1)">bad</a>']],
            ['type' => 'video', 'data' => ['url' => 'https://youtu.be/dQw4w9WgXcQ']],
            ['type' => 'video', 'data' => ['url' => 'https://evil.example.com/v']],
        ]);

        $this->actingAs($this->siswa)->get(route('learn.lesson', $lesson))
            ->assertInertia(fn (Assert $page) => $page
                ->has('blocks', 2)
                ->where('blocks.0.html', fn ($html) => ! str_contains($html, 'script') && ! str_contains($html, 'onclick') && ! str_contains($html, 'javascript:'))
                ->where('blocks.1.embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'));
    }

    public function test_embed_url_handles_youtube_and_bunny(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/abc_DEF-123?rel=0', LessonContent::embedUrl('https://www.youtube.com/watch?v=abc_DEF-123&t=5'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/abc_DEF-123?rel=0', LessonContent::embedUrl('https://youtube.com/shorts/abc_DEF-123'));
        $this->assertSame('https://iframe.mediadelivery.net/embed/123/abc-def', LessonContent::embedUrl('https://player.mediadelivery.net/play/123/abc-def'));
        $this->assertNull(LessonContent::embedUrl('http://youtube.com/watch?v=abc_DEF-123'));
        $this->assertNull(LessonContent::embedUrl('https://example.com'));
    }

    private function quiz(array $attrs = []): Quiz
    {
        $quiz = Quiz::create(['title' => 'Q', 'passing_score' => 50, 'is_published' => true, 'unit_id' => $this->unit->id, ...$attrs]);
        $quiz->questions()->create(['type' => 'multiple_choice', 'prompt' => 'Pick', 'options' => ['choices' => ['a', 'b']], 'answer' => ['index' => 1], 'order' => 1]);
        $quiz->questions()->create(['type' => 'true_false', 'prompt' => 'True?', 'answer' => ['value' => true], 'explanation' => 'Because.', 'order' => 2]);

        return $quiz;
    }

    public function test_quiz_page_never_sends_answer_key(): void
    {
        $quiz = $this->quiz();

        $response = $this->actingAs($this->siswa)->get(route('quiz.show', $quiz))->assertOk();
        $props = json_encode($response->viewData('page')['props']);

        $this->assertStringNotContainsString('"answer"', $props);
        $this->assertStringNotContainsString('Because.', $props);
    }

    public function test_submitting_quiz_grades_and_shows_result(): void
    {
        $quiz = $this->quiz();
        [$q1, $q2] = $quiz->questions()->get()->all();

        $this->actingAs($this->siswa)
            ->post(route('quiz.submit', $quiz), ['answers' => [$q1->id => 1, $q2->id => false]])
            ->assertRedirect();

        $attempt = QuizAttempt::sole();
        $this->assertSame(50, $attempt->score);
        $this->assertSame($this->siswa->id, $attempt->user_id);

        $this->get(route('quiz.result', [$quiz, $attempt]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('attempt.score', 50)
                ->where('attempt.passed', true)
                ->where('questions.0.is_correct', true)
                ->where('questions.1.is_correct', false)
                ->where('questions.1.explanation', 'Because.'));
    }

    public function test_students_cannot_see_others_results_or_unpublished_quizzes(): void
    {
        $quiz = $this->quiz();
        $attempt = QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $this->siswa->id, 'score' => 100, 'finished_at' => now()]);
        $other = User::factory()->create(['level_id' => $this->level->id]);

        $this->actingAs($other)->get(route('quiz.result', [$quiz, $attempt]))->assertNotFound();
        $this->actingAs($this->siswa)->get(route('quiz.show', $this->quiz(['is_published' => false])))->assertNotFound();
    }

    public function test_guru_preview_cannot_submit_quiz(): void
    {
        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();

        $this->actingAs($guru)->post(route('quiz.submit', $this->quiz()), ['answers' => []])->assertForbidden();
        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_late_quiz_answers_are_rejected_even_when_the_browser_claims_a_new_start(): void
    {
        $quiz = $this->quiz(['time_limit' => 1]);
        $this->actingAs($this->siswa)->get(route('quiz.show', $quiz))->assertOk();

        $this->travel(2)->minutes();

        $this->post(route('quiz.submit', $quiz), ['answers' => [], 'started_at' => now()->toIso8601String()])
            ->assertRedirect(route('learn.unit', $this->unit))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertSame(0, $quiz->attempts()->count());
    }

    public function test_timed_quiz_cannot_be_submitted_without_opening_it_first(): void
    {
        $quiz = $this->quiz(['time_limit' => 1]);

        $this->actingAs($this->siswa)
            ->post(route('quiz.submit', $quiz), ['answers' => [], 'started_at' => now()->toIso8601String()]);

        $this->assertSame(0, $quiz->attempts()->count());
    }

    public function test_automatic_submit_right_after_time_is_up_still_counts(): void
    {
        $this->freezeSecond();
        $quiz = $this->quiz(['time_limit' => 1]);
        $openedAt = now();
        $this->actingAs($this->siswa)->get(route('quiz.show', $quiz));

        $this->travel(70)->seconds();
        $this->post(route('quiz.submit', $quiz), ['answers' => []]);

        $this->assertTrue($quiz->attempts()->sole()->started_at->equalTo($openedAt));
    }

    public function test_reloading_a_timed_quiz_does_not_restart_the_clock(): void
    {
        $this->freezeSecond();
        $quiz = $this->quiz(['time_limit' => 1]);
        $this->actingAs($this->siswa)->get(route('quiz.show', $quiz))
            ->assertInertia(fn (Assert $page) => $page->where('time_left', 60));

        $this->travel(40)->seconds();
        $this->get(route('quiz.show', $quiz))
            ->assertInertia(fn (Assert $page) => $page->where('time_left', 20));

        // Setelah waktunya lewat, membuka kuis lagi berarti percobaan baru.
        $this->travel(40)->seconds();
        $this->get(route('quiz.show', $quiz))
            ->assertInertia(fn (Assert $page) => $page->where('time_left', 60));
    }

    public function test_submitting_a_timed_quiz_ends_that_attempt(): void
    {
        $quiz = $this->quiz(['time_limit' => 1]);
        $this->actingAs($this->siswa)->get(route('quiz.show', $quiz));

        $this->post(route('quiz.submit', $quiz), ['answers' => []]);
        $this->post(route('quiz.submit', $quiz), ['answers' => []]);

        $this->assertSame(1, $quiz->attempts()->count());
    }
}
