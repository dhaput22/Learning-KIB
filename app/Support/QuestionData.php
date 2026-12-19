<?php

namespace App\Support;

use App\Enums\QuestionType;
use Illuminate\Support\Arr;

/**
 * Konversi data soal antara form Filament (field "virtual" yang mudah diisi guru)
 * dan format penyimpanan di kolom `options` / `answer` (json).
 *
 * Format penyimpanan per tipe:
 *  - multiple_choice: options {choices: string[]},           answer {index: int}
 *  - listening:       options {audio: path, choices: string[]}, answer {index: int}
 *  - true_false:      options null,                           answer {value: bool}
 *  - fill_blank:      options null,                           answer {accepted: string[]}   (prompt memakai ___)
 *  - matching:        options {left: string[], right: string[] (diurutkan abjad)}, answer {pairs: [{left, right}]}
 */
class QuestionData
{
    /** Field form yang tidak ada di tabel `questions`. */
    public const FORM_FIELDS = ['choices', 'audio', 'tf_answer', 'accepted', 'pairs'];

    /**
     * @param  array<string, mixed>  $data  data form satu soal
     * @return array<string, mixed> data siap disimpan ke model Question
     */
    public static function toStorage(array $data): array
    {
        $type = QuestionType::from($data['type'] instanceof QuestionType ? $data['type']->value : $data['type']);

        [$options, $answer] = match ($type) {
            QuestionType::MultipleChoice => self::choicesToStorage($data['choices'] ?? []),
            QuestionType::Listening => (function () use ($data) {
                [$options, $answer] = self::choicesToStorage($data['choices'] ?? []);

                return [['audio' => $data['audio'] ?? null, ...$options], $answer];
            })(),
            QuestionType::TrueFalse => [null, ['value' => filter_var($data['tf_answer'] ?? false, FILTER_VALIDATE_BOOLEAN)]],
            QuestionType::FillBlank => [null, ['accepted' => array_values(array_filter(array_map(fn ($a) => trim((string) $a), self::list($data['accepted'] ?? null)), fn (string $a) => $a !== ''))]],
            QuestionType::Matching => self::pairsToStorage($data['pairs'] ?? []),
        };

        return [
            ...Arr::except($data, self::FORM_FIELDS),
            'type' => $type->value,
            'options' => $options,
            'answer' => $answer,
        ];
    }

    /**
     * @param  array<string, mixed>  $data  atribut Question (options & answer sudah berupa array)
     * @return array<string, mixed> data untuk mengisi form
     */
    public static function toForm(array $data): array
    {
        $options = self::decode($data['options'] ?? null) ?? [];
        $answer = self::decode($data['answer'] ?? null) ?? [];
        $type = $data['type'] instanceof QuestionType ? $data['type'] : QuestionType::tryFrom((string) ($data['type'] ?? ''));

        $form = Arr::except($data, ['options', 'answer']);

        match ($type) {
            QuestionType::MultipleChoice, QuestionType::Listening => $form['choices'] = collect(self::list($options['choices'] ?? null))
                ->map(fn (string $text, int $i) => ['text' => $text, 'is_correct' => $i === ($answer['index'] ?? null)])
                ->all(),
            QuestionType::TrueFalse => $form['tf_answer'] = ($answer['value'] ?? true) ? '1' : '0',
            QuestionType::FillBlank => $form['accepted'] = $answer['accepted'] ?? [],
            QuestionType::Matching => $form['pairs'] = $answer['pairs'] ?? [],
            default => null,
        };

        if ($type === QuestionType::Listening) {
            $form['audio'] = $options['audio'] ?? null;
        }

        return $form;
    }

    /**
     * @param  array<array-key, mixed>  $choices
     * @return array{0: array{choices: list<string>}, 1: array{index: int|null}}
     */
    private static function choicesToStorage(array $choices): array
    {
        $choices = array_values($choices);
        $correct = collect($choices)->search(fn ($c) => (bool) ($c['is_correct'] ?? false));

        return [
            ['choices' => array_map(fn ($c) => trim((string) ($c['text'] ?? '')), $choices)],
            ['index' => $correct === false ? null : $correct],
        ];
    }

    /**
     * @param  array<array-key, mixed>  $pairs
     * @return array{0: array{left: list<string>, right: list<string>}, 1: array{pairs: list<array{left: string, right: string}>}}
     */
    private static function pairsToStorage(array $pairs): array
    {
        $pairs = array_values(array_map(fn ($p) => [
            'left' => trim((string) ($p['left'] ?? '')),
            'right' => trim((string) ($p['right'] ?? '')),
        ], $pairs));

        $right = array_column($pairs, 'right');
        sort($right, SORT_NATURAL | SORT_FLAG_CASE); // jangan bocorkan urutan jawaban

        return [
            ['left' => array_column($pairs, 'left'), 'right' => $right],
            ['pairs' => $pairs],
        ];
    }

    /** @return array<array-key, mixed>|null */
    private static function decode(mixed $value): ?array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : null;
    }

    /** @return array<array-key, mixed> nilai non-array dianggap kosong */
    private static function list(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
