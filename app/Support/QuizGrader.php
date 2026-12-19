<?php

namespace App\Support;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Support\Str;

/**
 * Menilai jawaban siswa. Format jawaban siswa per tipe:
 *  - multiple_choice / listening: int (index pilihan)
 *  - true_false: bool
 *  - fill_blank: string
 *  - matching: array<string, string> (kiri => kanan)
 */
class QuizGrader
{
    public static function isCorrect(Question $question, mixed $given): bool
    {
        $answer = $question->answer ?? [];

        return match ($question->type) {
            QuestionType::MultipleChoice, QuestionType::Listening => is_numeric($given)
                && isset($answer['index'])
                && (int) $given === (int) $answer['index'],

            QuestionType::TrueFalse => $given !== null
                && isset($answer['value'])
                && filter_var($given, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === (bool) $answer['value'],

            QuestionType::FillBlank => is_scalar($given)
                && collect(is_array($answer['accepted'] ?? null) ? $answer['accepted'] : [])
                    ->map(fn ($a) => self::normalize((string) $a))
                    ->contains(self::normalize((string) $given)),

            QuestionType::Matching => is_array($given)
                && is_array($pairs = $answer['pairs'] ?? null) && $pairs !== []
                && collect($pairs)->every(fn ($p) => isset($given[$p['left']])
                    && self::normalize((string) $given[$p['left']]) === self::normalize($p['right'])),
        };
    }

    /**
     * Skor 0–100 (dibulatkan) dari daftar [question_id => jawaban].
     *
     * @param  iterable<Question>  $questions
     * @param  array<int|string, mixed>  $answers
     */
    public static function score(iterable $questions, array $answers): int
    {
        $total = 0;
        $correct = 0;

        foreach ($questions as $question) {
            $total++;
            if (self::isCorrect($question, $answers[$question->id] ?? null)) {
                $correct++;
            }
        }

        return $total === 0 ? 0 : (int) round($correct / $total * 100);
    }

    /** Abaikan huruf besar/kecil, spasi berlebih, dan tanda baca di ujung. */
    public static function normalize(string $text): string
    {
        return Str::of($text)->squish()->lower()->trim(" \t\n\r\0\x0B.,!?;:\"'")->toString();
    }
}
