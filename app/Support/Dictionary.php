<?php

namespace App\Support;

use App\Models\DictionaryEntry;
use App\Models\LessonBlock;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Kamus Inggris → Indonesia dari layanan gratis:
 *  - definisi, cara baca, sebagian terjemahan: Wiktionary lewat freedictionaryapi.com (CC BY-SA)
 *  - usulan terjemahan: MyMemory, diperiksa silang dengan entri Indonesia di Wiktionary
 *  - rekaman pelafalan: Wikimedia Commons, dimuat langsung oleh browser siswa
 *
 * Hasil lengkap disimpan sebagai teks di tabel dictionary_entries; audio tidak pernah disimpan.
 */
class Dictionary
{
    private const ENTRIES_URL = 'https://freedictionaryapi.com/api/v1/entries/';

    /** Huruf Inggris, spasi, tanda hubung, apostrof; maksimal 60 karakter. */
    public static function normalize(string $word): ?string
    {
        $word = Str::of($word)->replace('’', "'")->squish()->lower()->trim(".,!?;:\"' ")->toString();

        return preg_match("/^[a-z][a-z' -]{0,59}$/", $word) ? $word : null;
    }

    /**
     * @param  string  $word  kata yang sudah dinormalkan
     * @return array{status: 'ok'|'not_found'|'unavailable', entry: DictionaryEntry|null}
     */
    public static function lookup(string $word): array
    {
        if ($entry = DictionaryEntry::firstWhere('word', $word)) {
            return ['status' => 'ok', 'entry' => $entry];
        }

        $missingKey = 'dictionary-missing:'.md5($word);
        if (Cache::has($missingKey)) {
            return ['status' => 'not_found', 'entry' => null];
        }

        $responses = self::pool([
            'entry' => [self::ENTRIES_URL.'en/'.rawurlencode($word), ['translations' => 'true']],
            'translation' => ['https://api.mymemory.translated.net/get', ['q' => $word, 'langpair' => 'en|id']],
        ]);

        // freedictionaryapi membalas 200 dengan daftar kosong untuk kata yang tidak ada.
        if (! $responses['entry']?->successful()) {
            return ['status' => 'unavailable', 'entry' => null];
        }

        $entries = self::rows($responses['entry']->json('entries'));
        if ($entries === []) {
            Cache::put($missingKey, true, now()->addDay());

            return ['status' => 'not_found', 'entry' => null];
        }

        $translation = self::translation($word, $entries, $responses['translation']);

        $attributes = [
            'translation' => $translation['text'],
            'translation_verified' => $translation['verified'],
            'phonetic' => self::phonetic($entries),
            'meanings' => self::meanings($entries),
        ];

        return [
            'status' => 'ok',
            // Hasil yang belum lengkap karena gangguan layanan tidak disimpan, supaya dicoba lagi nanti.
            'entry' => $translation['complete']
                ? DictionaryEntry::createOrFirst(['word' => $word], $attributes)
                : new DictionaryEntry(['word' => $word, ...$attributes]),
        ];
    }

    /**
     * Rekaman penutur Amerika di Wikimedia Commons. Alamatnya bisa dihitung dari nama berkas,
     * tetapi tidak semua kata punya rekaman; browser beralih ke suara perangkat jika tidak ada.
     *
     * @return array{url: string, source_url: string}
     */
    public static function audio(string $word): array
    {
        $file = 'En-us-'.str_replace(' ', '_', $word).'.ogg';
        $hash = md5($file);
        $name = rawurlencode($file);

        return [
            // MP3 supaya bisa diputar di iPhone (berkas aslinya OGG).
            'url' => "https://upload.wikimedia.org/wikipedia/commons/transcoded/{$hash[0]}/".substr($hash, 0, 2)."/{$name}/{$name}.mp3",
            'source_url' => "https://commons.wikimedia.org/wiki/File:{$name}",
        ];
    }

    /** Kata dasar dari bentuk seperti "went" (simple past of go). */
    public static function baseWord(DictionaryEntry $entry): ?string
    {
        $definition = $entry->meanings[0]['definitions'][0]['text'] ?? '';

        return preg_match('/^(?:[a-z\/ -]*\b)?(?:past|participle|plural|singular|present|comparative|superlative|indicative|form)\b[a-z\/ -]* of ([a-z][a-z-]*)\b/i', $definition, $m)
            ? self::normalize($m[1])
            : null;
    }

    /** Arti dari kosakata yang ditulis guru; lebih tepercaya daripada kamus otomatis. */
    public static function teacherMeaning(string $word): ?string
    {
        $blocks = LessonBlock::query()
            ->where('type', 'vocabulary')
            ->whereHas('lesson', fn ($q) => $q->where('is_published', true))
            ->lazyById();

        foreach ($blocks as $block) {
            foreach (LessonContent::vocabularyItems($block->content ?? []) as $item) {
                if ($item['meaning'] !== '' && self::normalize($item['text']) === $word) {
                    return $item['meaning'];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, array{0: string, 1: array<string, string>}>  $requests
     * @return array<string, Response|null> null = gagal terhubung
     */
    private static function pool(array $requests): array
    {
        $options = [];
        if (PHP_OS_FAMILY === 'Windows') {
            // PHP di Windows tidak membawa daftar sertifikat; pakai milik sistem.
            $options['curl'] = [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA];
        }

        try {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn (string $key) => $pool->as($key)
                    ->withOptions($options)
                    ->withUserAgent('elearning-dictionary/1.0')
                    ->connectTimeout(4)
                    ->timeout(8)
                    ->get(...$requests[$key]),
                array_keys($requests),
            ));
        } catch (Throwable $e) {
            report($e);
            $responses = [];
        }

        return Arr::map($requests, fn ($_, string $key) => ($responses[$key] ?? null) instanceof Response ? $responses[$key] : null);
    }

    /** @return list<array<string, mixed>> */
    private static function rows(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    /**
     * MyMemory berisi kiriman umum yang kadang ngawur ("apple" → "rexo eternus"), sedangkan terjemahan
     * di Wiktionary sering hanya untuk arti sampingan ("friend" → "pacar"). Karena itu semua usulan
     * diperiksa balik: entri Indonesianya harus memang berarti kata yang dicari.
     *
     * @param  list<array<string, mixed>>  $entries
     * @return array{text: string|null, verified: bool, complete: bool}
     */
    private static function translation(string $word, array $entries, ?Response $response): array
    {
        $complete = $response?->successful() && (int) $response->json('responseStatus') === 200;

        $suggested = collect($complete ? self::rows($response->json('matches')) : [])
            ->filter(fn (array $m) => self::normalize((string) ($m['segment'] ?? '')) === $word)
            ->map(fn (array $m) => self::normalize((string) ($m['translation'] ?? '')))
            ->filter(fn (?string $t) => $t !== null && $t !== $word);
        $votes = $suggested->countBy()->sortDesc();

        $fromWiktionary = collect($entries)
            ->flatMap(fn (array $e) => self::rows($e['senses'] ?? null))
            ->flatMap(fn (array $s) => self::rows($s['translations'] ?? null))
            ->filter(fn (array $t) => ($t['language']['code'] ?? null) === 'id')
            ->map(fn (array $t) => self::normalize((string) ($t['word'] ?? '')))
            ->filter()
            ->unique();

        $candidates = $votes->keys()->take(4)->merge($fromWiktionary->take(4))->unique()->map(strval(...))->values()->all();
        if ($candidates === []) {
            return ['text' => null, 'verified' => false, 'complete' => $complete];
        }

        $checks = self::pool(array_combine(
            $candidates,
            array_map(fn (string $c) => [self::ENTRIES_URL.'id/'.rawurlencode($c), []], $candidates),
        ));

        $verified = [];
        foreach ($checks as $candidate => $check) {
            $complete = $complete && $check?->successful();
            if ($check?->successful() && self::means($word, self::rows($check->json('entries')))) {
                $verified[] = (string) $candidate;
            }
        }
        if ($verified !== []) {
            return ['text' => implode(', ', array_slice($verified, 0, 3)), 'verified' => true, 'complete' => $complete];
        }

        // Tidak ada yang lolos: pakai usulan yang disepakati ≥2 sumber, dan tandai belum diperiksa.
        $fallback = $fromWiktionary->first() ?? $votes->filter(fn (int $count) => $count > 1)->keys()->first();

        return ['text' => $fallback === null ? null : (string) $fallback, 'verified' => false, 'complete' => $complete];
    }

    /**
     * Apakah salah satu arti entri Indonesia ini persis kata Inggris yang dicari?
     *
     * @param  list<array<string, mixed>>  $entries
     */
    private static function means(string $word, array $entries): bool
    {
        foreach ($entries as $entry) {
            foreach (self::rows($entry['senses'] ?? null) as $sense) {
                // "(transitive) to borrow; to lend (sth)" → ["borrow", "lend"]
                $gloss = (string) preg_replace('/\([^)]*\)/', '', self::definition($sense));
                foreach (preg_split('/[,;:.\/]/', $gloss) ?: [] as $part) {
                    if (preg_replace('/^(to|a|an|the) /', '', Str::lower(trim($part))) === $word) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /** @param  array<string, mixed>  $sense */
    private static function definition(array $sense): string
    {
        return is_string($sense['definition'] ?? null) ? trim($sense['definition']) : '';
    }

    /** @param  list<array<string, mixed>>  $entries */
    private static function phonetic(array $entries): ?string
    {
        $all = collect($entries)
            ->flatMap(fn (array $e) => self::rows($e['pronunciations'] ?? null))
            ->filter(fn (array $p) => ($p['type'] ?? null) === 'ipa' && filled($p['text'] ?? null));
        $american = $all->first(fn (array $p) => array_intersect((array) ($p['tags'] ?? []), ['US', 'General American']) !== []);

        return ($american ?? $all->first())['text'] ?? null;
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return list<array{part_of_speech: string, definitions: list<array{text: string, example: string|null}>}>
     */
    private static function meanings(array $entries): array
    {
        $groups = [];
        foreach ($entries as $entry) {
            $part = (string) ($entry['partOfSpeech'] ?? '');
            foreach (self::rows($entry['senses'] ?? null) as $sense) {
                $tags = array_map(fn ($t) => Str::lower((string) $t), (array) ($sense['tags'] ?? []));
                if (self::definition($sense) === ''
                    || array_intersect($tags, ['obsolete', 'archaic', 'vulgar', 'offensive', 'derogatory', 'slur', 'dated', 'historical', 'rare']) !== []
                    || count($groups[$part] ?? []) >= 2
                    || (! isset($groups[$part]) && count($groups) >= 3)) {
                    continue;
                }
                $example = Arr::first((array) ($sense['examples'] ?? []), fn ($e) => is_string($e) && mb_strlen($e) <= 160);
                $groups[$part][] = ['text' => self::definition($sense), 'example' => $example];
            }
        }

        return array_map(
            fn (string $part, array $definitions) => ['part_of_speech' => $part, 'definitions' => $definitions],
            array_map(strval(...), array_keys($groups)),
            array_values($groups),
        );
    }
}
