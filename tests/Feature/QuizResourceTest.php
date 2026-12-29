<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Enums\Role;
use App\Filament\Resources\Quizzes\Pages\CreateQuiz;
use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Filament\Resources\Quizzes\Pages\ListQuizzes;
use App\Models\Level;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Unit;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuizResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();
        $this->actingAs($guru);
        Filament::setCurrentPanel('admin');
    }

    public function test_guru_can_create_quiz_with_mixed_questions(): void
    {
        Livewire::test(CreateQuiz::class)
            ->fillForm([
                'title' => 'Past tense',
                'passing_score' => 70,
            ])
            ->set('data.questions', [
                'q1' => [
                    'type' => 'multiple_choice',
                    'prompt' => 'Yesterday I ___ to school.',
                    'choices' => [
                        'c1' => ['text' => 'go', 'is_correct' => false],
                        'c2' => ['text' => 'went', 'is_correct' => true],
                    ],
                    'explanation' => 'Yesterday → past tense.',
                ],
                'q2' => ['type' => 'true_false', 'prompt' => '"Went" is past tense.', 'tf_answer' => true],
                'q3' => ['type' => 'fill_blank', 'prompt' => 'She ___ a book.', 'accepted' => ['read']],
                'q4' => ['type' => 'matching', 'prompt' => 'Match', 'pairs' => [
                    'p1' => ['left' => 'cat', 'right' => 'kucing'],
                    'p2' => ['left' => 'dog', 'right' => 'anjing'],
                ]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $quiz = Quiz::sole();
        $questions = $quiz->questions()->get()->each->makeVisible('answer');

        $this->assertSame([1, 2, 3, 4], $questions->pluck('order')->all());
        $this->assertSame(['index' => 1], $questions[0]->answer);
        $this->assertSame(['value' => true], $questions[1]->answer);
        $this->assertSame(['accepted' => ['read']], $questions[2]->answer);
        $this->assertSame(['anjing', 'kucing'], $questions[3]->options['right']);
    }

    public function test_multiple_choice_needs_exactly_one_correct_choice(): void
    {
        Livewire::test(CreateQuiz::class)
            ->fillForm(['title' => 'Bad', 'passing_score' => 70])
            ->set('data.questions', [
                'q1' => ['type' => 'multiple_choice', 'prompt' => 'Pick', 'choices' => [
                    'c1' => ['text' => 'a', 'is_correct' => false],
                    'c2' => ['text' => 'b', 'is_correct' => false],
                ]],
            ])
            ->call('create')
            ->assertHasFormErrors(['questions.q1.choices']);

        $this->assertDatabaseCount('quizzes', 0);
    }

    public function test_edit_form_shows_existing_answers(): void
    {
        $quiz = Quiz::create(['title' => 'Colors', 'passing_score' => 70]);
        $quiz->questions()->create([
            'type' => QuestionType::TrueFalse,
            'prompt' => 'Sky is blue',
            'answer' => ['value' => false],
            'order' => 1,
        ]);

        $component = Livewire::test(EditQuiz::class, ['record' => $quiz->getRouteKey()]);
        $state = array_values($component->get('data.questions'));

        $this->assertFalse((bool) $state[0]['tf_answer']);

        $component->call('save')->assertHasNoFormErrors();
        $this->assertSame(['value' => false], Question::sole()->makeVisible('answer')->answer);
    }

    public function test_answer_key_is_hidden_when_serialized(): void
    {
        $quiz = Quiz::create(['title' => 'x', 'passing_score' => 70]);
        $question = $quiz->questions()->create(['type' => 'true_false', 'prompt' => 'p', 'answer' => ['value' => true]]);

        $this->assertArrayNotHasKey('answer', $question->toArray());
    }

    public function test_list_page_renders(): void
    {
        $quiz = Quiz::create(['title' => 'Listed', 'passing_score' => 70]);

        Livewire::test(ListQuizzes::class)->assertCanSeeTableRecords([$quiz]);
    }

    public function test_quiz_without_lesson_or_unit_can_only_be_saved_as_draft(): void
    {
        $form = [
            'title' => 'Orphan',
            'passing_score' => 70,
            'questions' => [
                'a' => ['type' => 'true_false', 'prompt' => 'Yes?', 'tf_answer' => '1'],
            ],
        ];

        Livewire::test(CreateQuiz::class)
            ->fillForm([...$form, 'is_published' => true])
            ->call('create')
            ->assertHasFormErrors(['is_published']);
        $this->assertDatabaseCount('quizzes', 0);

        Livewire::test(CreateQuiz::class)
            ->fillForm([...$form, 'is_published' => false])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertDatabaseCount('quizzes', 1);
    }

    public function test_quiz_without_lesson_or_unit_cannot_be_published_from_the_list(): void
    {
        $orphan = Quiz::create(['title' => 'Orphan', 'passing_score' => 70]);
        $placed = Quiz::create(['title' => 'Placed', 'passing_score' => 70, 'unit_id' => $this->unit()->id]);

        Livewire::test(ListQuizzes::class)
            ->call('updateTableColumnState', 'is_published', (string) $orphan->id, true)
            ->call('updateTableColumnState', 'is_published', (string) $placed->id, true);

        $this->assertFalse($orphan->fresh()->is_published);
        $this->assertTrue($placed->fresh()->is_published);
    }

    private function unit(): Unit
    {
        $level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);

        return Unit::create(['level_id' => $level->id, 'title' => 'Greetings']);
    }
}
