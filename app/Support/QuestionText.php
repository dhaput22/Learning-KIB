<?php

namespace App\Support;

use App\Enums\QuestionType;
use App\Models\Question;

/** Teks jawaban benar sebuah soal untuk dokumen cetak. */
class QuestionText
{
    public static function correctAnswer(Question $question): string
    {
        $answer = $question->answer ?? [];
        $list = fn (mixed $value): array => is_array($value) ? $value : [];

        $text = match ($question->type) {
            QuestionType::MultipleChoice, QuestionType::Listening => self::choice($list($question->options['choices'] ?? null), $answer['index'] ?? null),
            QuestionType::TrueFalse => isset($answer['value']) ? ($answer['value'] ? 'Benar' : 'Salah') : '',
            QuestionType::FillBlank => implode(' / ', $list($answer['accepted'] ?? null)),
            QuestionType::Matching => implode('; ', array_map(
                fn (array $pair) => "{$pair['left']} → {$pair['right']}",
                $list($answer['pairs'] ?? null),
            )),
        };

        return $text === '' ? '—' : $text;
    }

    /** @param  array<array-key, mixed>  $choices */
    private static function choice(array $choices, mixed $index): string
    {
        return is_int($index) && isset($choices[$index]) ? chr(65 + $index).'. '.$choices[$index] : '';
    }
}
