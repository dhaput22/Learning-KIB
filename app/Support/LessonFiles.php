<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\LessonBlock;
use Illuminate\Support\Facades\Storage;

/** Berkas (gambar, audio, PDF) yang diunggah lewat blok lesson. */
class LessonFiles
{
    /**
     * Hapus berkas milik blok yang sudah terhapus, kecuali yang masih dipakai blok lain.
     *
     * @param  iterable<LessonBlock>  $blocks
     */
    public static function deleteUnused(iterable $blocks): void
    {
        foreach ($blocks as $block) {
            foreach (self::paths($block) as $path) {
                if (LessonBlock::whereLike('content', '%'.basename($path).'%')->exists()) {
                    continue;
                }

                // PDF lama tersimpan di disk publik, PDF baru di disk privat.
                Storage::disk('public')->delete($path);
                Storage::disk('local')->delete($path);
            }
        }
    }

    /** @return list<string> */
    private static function paths(LessonBlock $block): array
    {
        $content = $block->content ?? [];

        $paths = match ($block->type) {
            BlockType::Image, BlockType::Audio, BlockType::Pdf => [$content['path'] ?? null],
            BlockType::Vocabulary => array_column(is_array($content['items'] ?? null) ? $content['items'] : [], 'audio'),
            default => [],
        };

        return array_values(array_filter($paths, fn (mixed $path) => is_string($path)
            && str_starts_with($path, 'lessons/')
            && ! str_contains($path, '..')));
    }
}
