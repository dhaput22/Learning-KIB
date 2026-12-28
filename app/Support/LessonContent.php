<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\LessonBlock;
use App\Models\Quiz;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Mengubah blok lesson menjadi data aman untuk halaman siswa. */
class LessonContent
{
    /**
     * @param  callable(Quiz): ?array<string, mixed>  $quizSummary
     * @return array<string, mixed>|null null jika blok tidak bisa ditampilkan
     */
    public static function present(LessonBlock $block, callable $quizSummary): ?array
    {
        $c = $block->content ?? [];

        $data = match ($block->type) {
            BlockType::Text => ['html' => self::sanitize((string) ($c['body'] ?? ''))],
            BlockType::Image => self::fileUrl($c['path'] ?? null) ? [
                'url' => self::fileUrl($c['path']),
                'caption' => $c['caption'] ?? null,
            ] : null,
            BlockType::Video => self::embedUrl((string) ($c['url'] ?? '')) ? [
                'embed_url' => self::embedUrl((string) $c['url']),
                'caption' => $c['caption'] ?? null,
            ] : null,
            BlockType::Audio => self::fileUrl($c['path'] ?? null) ? [
                'url' => self::fileUrl($c['path']),
                'title' => $c['title'] ?? null,
                'transcript' => $c['transcript'] ?? null,
            ] : null,
            BlockType::Vocabulary => ($items = self::vocabularyItems($c)) !== [] ? [
                'title' => filled($c['title'] ?? null) ? $c['title'] : 'Kosakata',
                'items' => $items,
            ] : null,
            BlockType::Pdf => self::pdfFilePath($c['path'] ?? null) ? [
                'url' => route('learn.pdf', [$block->lesson_id, $block->id]),
                'download_url' => route('learn.pdf', [$block->lesson_id, $block->id, 'download' => 1]),
                'title' => self::pdfTitle($c),
            ] : null,
            BlockType::Quiz => is_numeric($c['quiz_id'] ?? null)
                && ($quiz = Quiz::find((int) $c['quiz_id'])) && ($summary = $quizSummary($quiz))
                ? ['quiz' => $summary]
                : null,
        };

        return $data === null ? null : ['id' => $block->id, 'type' => $block->type->value, ...$data];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return list<array{text: string, phonetic: ?string, meaning: string, example: ?string, example_meaning: ?string, audio_url: ?string}>
     */
    public static function vocabularyItems(array $content): array
    {
        $items = [];

        foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
            if (! is_array($item) || blank($item['text'] ?? null)) {
                continue;
            }

            $items[] = [
                'text' => (string) $item['text'],
                'phonetic' => $item['phonetic'] ?? null,
                'meaning' => (string) ($item['meaning'] ?? ''),
                'example' => $item['example'] ?? null,
                'example_meaning' => $item['example_meaning'] ?? null,
                'audio_url' => self::fileUrl($item['audio'] ?? null),
            ];
        }

        return $items;
    }

    public static function sanitize(string $html): string
    {
        static $sanitizer = null;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowLinkSchemes(['https', 'http', 'mailto'])
                ->forceAttribute('a', 'target', '_blank')
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(200_000)
        );

        return $sanitizer->sanitize($html);
    }

    /** @param  array<string, mixed>  $content */
    public static function pdfTitle(array $content): string
    {
        if (filled($content['title'] ?? null)) {
            return (string) $content['title'];
        }

        return pathinfo((string) ($content['original_name'] ?? $content['path'] ?? 'Materi'), PATHINFO_FILENAME);
    }

    /** Lokasi file PDF: disk privat (upload baru) atau disk publik (upload lama). */
    public static function pdfFilePath(?string $path): ?string
    {
        if (blank($path) || str_contains($path, '..')) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->path($path);
            }
        }

        return null;
    }

    public static function fileUrl(?string $path): ?string
    {
        return filled($path) ? Storage::disk('public')->url($path) : null;
    }

    /** Link YouTube / Bunny Stream → URL embed. Link lain ditolak (null). */
    public static function embedUrl(string $url): ?string
    {
        $parts = parse_url(trim($url));
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        if (($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        $youtubeId = match (true) {
            in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true) && $path === '/watch' => is_string($query['v'] ?? null) ? $query['v'] : null,
            in_array($host, ['youtube.com', 'www.youtube.com'], true) && preg_match('#^/(embed|shorts|live)/([\w-]+)#', $path, $m) => $m[2],
            $host === 'youtu.be' => ltrim($path, '/'),
            default => null,
        };

        if ($youtubeId !== null) {
            return preg_match('/^[\w-]{6,20}$/', $youtubeId)
                ? "https://www.youtube-nocookie.com/embed/{$youtubeId}?rel=0"
                : null;
        }

        if (in_array($host, ['iframe.mediadelivery.net', 'player.mediadelivery.net'], true)
            && preg_match('#^/(embed|play)/(\d+)/([\w-]+)#', $path, $m)) {
            return "https://iframe.mediadelivery.net/embed/{$m[2]}/{$m[3]}";
        }

        return null;
    }
}
