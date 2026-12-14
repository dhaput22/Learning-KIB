<?php

namespace Tests\Unit;

use App\Models\Question;
use App\Support\QuestionData;
use App\Support\QuizGrader;
use PHPUnit\Framework\TestCase;

class QuizGraderTest extends TestCase
{
    private function question(array $form, int $id = 1): Question
    {
        $q = new Question(QuestionData::toStorage(['prompt' => 'Q', ...$form]));
        $q->id = $id;

        return $q;
    }

    public function test_multiple_choice(): void
    {
        $q = $this->question(['type' => 'multiple_choice', 'choices' => [
            ['text' => 'go', 'is_correct' => false],
            ['text' => 'went', 'is_correct' => true],
            ['text' => 'gone', 'is_correct' => false],
        ]]);

        $this->assertSame(['choices' => ['go', 'went', 'gone']], $q->options);
        $this->assertTrue(QuizGrader::isCorrect($q, 1));
        $this->assertTrue(QuizGrader::isCorrect($q, '1'));
        $this->assertFalse(QuizGrader::isCorrect($q, 0));
        $this->assertFalse(QuizGrader::isCorrect($q, null));
    }

    public function test_listening_keeps_audio(): void
    {
        $q = $this->question(['type' => 'listening', 'audio' => 'quizzes/audio/a.mp3', 'choices' => [
            ['text' => 'cat', 'is_correct' => true],
            ['text' => 'cut', 'is_correct' => false],
        ]]);

        $this->assertSame('quizzes/audio/a.mp3', $q->options['audio']);
        $this->assertTrue(QuizGrader::isCorrect($q, 0));
    }

    public function test_true_false(): void
    {
        $q = $this->question(['type' => 'true_false', 'tf_answer' => '0']);

        $this->assertTrue(QuizGrader::isCorrect($q, false));
        $this->assertTrue(QuizGrader::isCorrect($q, 'false'));
        $this->assertFalse(QuizGrader::isCorrect($q, true));
        $this->assertFalse(QuizGrader::isCorrect($q, null));
    }

    public function test_fill_blank_is_lenient_on_case_space_and_punctuation(): void
    {
        $q = $this->question(['type' => 'fill_blank', 'accepted' => ['went', ' Went to ']]);

        $this->assertTrue(QuizGrader::isCorrect($q, 'WENT'));
        $this->assertTrue(QuizGrader::isCorrect($q, 'went   to.'));
        $this->assertFalse(QuizGrader::isCorrect($q, 'go'));
        $this->assertFalse(QuizGrader::isCorrect($q, ''));
    }

    public function test_matching_hides_answer_order_and_grades_all_pairs(): void
    {
        $q = $this->question(['type' => 'matching', 'pairs' => [
            ['left' => 'red', 'right' => 'merah'],
            ['left' => 'blue', 'right' => 'biru'],
            ['left' => 'green', 'right' => 'hijau'],
        ]]);

        $this->assertSame(['biru', 'hijau', 'merah'], $q->options['right']);
        $this->assertTrue(QuizGrader::isCorrect($q, ['red' => 'merah', 'blue' => 'Biru', 'green' => 'hijau']));
        $this->assertFalse(QuizGrader::isCorrect($q, ['red' => 'merah', 'blue' => 'hijau', 'green' => 'biru']));
        $this->assertFalse(QuizGrader::isCorrect($q, ['red' => 'merah']));
    }

    public function test_form_roundtrip(): void
    {
        $form = ['type' => 'multiple_choice', 'prompt' => 'Q', 'choices' => [
            ['text' => 'a', 'is_correct' => false],
            ['text' => 'b', 'is_correct' => true],
        ]];
        $stored = QuestionData::toStorage($form);

        $this->assertSame($form, QuestionData::toForm($stored));
    }

    public function test_score_is_percentage(): void
    {
        $questions = [
            $this->question(['type' => 'true_false', 'tf_answer' => '1'], 1),
            $this->question(['type' => 'true_false', 'tf_answer' => '1'], 2),
            $this->question(['type' => 'true_false', 'tf_answer' => '1'], 3),
        ];

        $this->assertSame(67, QuizGrader::score($questions, [1 => true, 2 => true, 3 => false]));
        $this->assertSame(0, QuizGrader::score([], []));
    }
}
