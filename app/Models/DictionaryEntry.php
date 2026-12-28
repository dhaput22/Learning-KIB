<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil pencarian Kamus yang disimpan supaya kata yang sama tidak diminta ulang.
 *
 * @property list<array{part_of_speech: string, definitions: list<array{text: string, example: string|null}>}> $meanings
 */
#[Fillable(['word', 'translation', 'translation_verified', 'phonetic', 'meanings'])]
class DictionaryEntry extends Model
{
    protected function casts(): array
    {
        return [
            'meanings' => 'array',
            'translation_verified' => 'boolean',
        ];
    }
}
