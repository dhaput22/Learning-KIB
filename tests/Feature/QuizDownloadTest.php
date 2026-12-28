<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\Unit;
use App\Models\User;
use App\Support\QuestionText;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class QuizDownloadTest extends TestCase
{
    use RefreshDatabase;

    private Quiz $quiz;

    private User $siswa;

    /** @var list<array<string, mixed>> data yang dikirim ke template PDF */
    private array $rendered = [];

    protected function setUp(): void
    {
        parent::setUp();

        $level = Level::create(['name' => 'Beginner']);
        $unit = Unit::create(['level_id' => $level->id, 'title' => 'Greetings']);
        $this->siswa = User::factory()->create(['level_id' => $level->id]);
        $this->quiz = Quiz::create(['unit_id' => $unit->id, 'title' => 'Kuis Greetings', 'passing_score' => 70, 'is_published' => true]);
        $this->quiz->questions()->createMany([
            ['type' => 'multiple_choice', 'prompt' => 'Pagi?', 'options' => ['choices' => ['Good night', 'Good morning']], 'answer' => ['index' => 1], 'explanation' => 'Pagi = morning.', 'order' => 1],
            ['type' => 'true_false', 'prompt' => 'Benar?', 'answer' => ['value' => false], 'order' => 2],
            ['type' => 'fill_blank', 'prompt' => 'My ___ is Rina.', 'answer' => ['accepted' => ['name', 'nama']], 'order' => 3],
            ['type' => 'matching', 'prompt' => 'Jodohkan', 'options' => ['left' => ['cat', 'dog'], 'right' => ['anjing', 'kucing']], 'answer' => ['pairs' => [['left' => 'cat', 'right' => 'kucing'], ['left' => 'dog', 'right' => 'anjing']]], 'order' => 4],
        ]);

        View::composer('pdf.quiz', function ($view) {
            $this->rendered[] = $view->getData();
        });
    }

    private function finishQuiz(): void
    {
        $this->quiz->attempts()->create(['user_id' => $this->siswa->id, 'score' => 50, 'started_at' => now(), 'finished_at' => now()]);
    }

    public function test_question_sheet_is_a_pdf_without_answers(): void
    {
        $response = $this->actingAs($this->siswa)->get(route('quiz.download', [$this->quiz, 'soal']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('kuis-greetings-soal.pdf');

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertSame([null], $this->rendered[0]['questions']->pluck('answer')->unique()->all());
        $this->assertSame([null], $this->rendered[0]['questions']->pluck('explanation')->unique()->all());
    }

    public function test_answer_key_requires_a_finished_attempt(): void
    {
        $url = route('quiz.download', [$this->quiz, 'kunci']);
        $this->actingAs($this->siswa)->get($url)->assertForbidden();
        $this->get(route('quiz.show', $this->quiz))
            ->assertInertia(fn (Assert $page) => $page->where('can_download_key', false));

        $this->finishQuiz();

        $this->get($url)->assertOk()->assertDownload('kuis-greetings-kunci-pembahasan.pdf');
        $this->assertSame('Pagi = morning.', $this->rendered[0]['questions'][0]['explanation']);
        $this->get(route('quiz.show', $this->quiz))
            ->assertInertia(fn (Assert $page) => $page->where('can_download_key', true));
    }

    public function test_answers_are_written_as_text_per_question_type(): void
    {
        $this->assertSame(
            ['B. Good morning', 'Salah', 'name / nama', 'cat → kucing; dog → anjing'],
            $this->quiz->questions()->get()->map(QuestionText::correctAnswer(...))->all(),
        );
    }

    public function test_other_levels_drafts_and_unknown_kinds_are_not_downloadable(): void
    {
        $outsider = User::factory()->create(['level_id' => Level::create(['name' => 'Advanced'])->id]);
        $this->actingAs($outsider)->get(route('quiz.download', [$this->quiz, 'soal']))->assertNotFound();

        $this->actingAs($this->siswa)->get("/kuis/{$this->quiz->id}/unduh/lain")->assertNotFound();
        $this->quiz->update(['is_published' => false]);
        $this->get(route('quiz.download', [$this->quiz, 'soal']))->assertNotFound();
    }

    public function test_guru_can_download_key_from_panel(): void
    {
        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();
        $this->actingAs($guru)->get(route('quiz.download', [$this->quiz, 'kunci']))->assertOk();

        Filament::setCurrentPanel('admin');
        Livewire::test(EditQuiz::class, ['record' => $this->quiz->getRouteKey()])
            ->assertActionHasUrl('downloadKey', route('quiz.download', [$this->quiz, 'kunci']));
    }
}
