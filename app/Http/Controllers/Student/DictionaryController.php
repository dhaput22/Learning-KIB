<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\DictionaryEntry;
use App\Support\Dictionary;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Kamus Inggris → Indonesia untuk kata apa saja, termasuk yang belum ada di materi. */
class DictionaryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $input = $request->query('q');
        $query = is_string($input) ? Str::of($input)->squish()->limit(60, '')->toString() : '';
        $word = Dictionary::normalize($query);

        $result = match (true) {
            $query === '' => null,
            $word === null => ['status' => 'invalid', 'entry' => null],
            default => Dictionary::lookup($word),
        };

        return Inertia::render('dictionary', [
            'query' => $query,
            'status' => $result['status'] ?? null,
            'entry' => isset($result['entry']) ? $this->present($result['entry']) : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function present(DictionaryEntry $entry): array
    {
        $teacherMeaning = Dictionary::teacherMeaning($entry->word);

        return [
            'word' => $entry->word,
            'phonetic' => $entry->phonetic,
            'translation' => $teacherMeaning ?? $entry->translation,
            'translation_verified' => $teacherMeaning !== null || $entry->translation_verified,
            'meanings' => $entry->meanings,
            'base_word' => Dictionary::baseWord($entry),
            'audio' => Dictionary::audio($entry->word),
            'source_url' => 'https://en.wiktionary.org/wiki/'.rawurlencode(str_replace(' ', '_', $entry->word)),
        ];
    }
}
