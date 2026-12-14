<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case FillBlank = 'fill_blank';
    case TrueFalse = 'true_false';
    case Matching = 'matching';
    case Listening = 'listening';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Pilihan ganda',
            self::FillBlank => 'Isian',
            self::TrueFalse => 'Benar / Salah',
            self::Matching => 'Menjodohkan',
            self::Listening => 'Listening',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
