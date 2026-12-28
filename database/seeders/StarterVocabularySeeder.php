<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kosakata awal KIB: 50 kata per level (Beginner, Elementary, Intermediate), 10 kata per lesson.
 * Aman dijalankan ulang: level yang sudah punya unitnya dilewati, jadi suntingan guru tidak tertimpa.
 *
 * php artisan db:seed --class=StarterVocabularySeeder
 */
class StarterVocabularySeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::words() as $slug => $topics) {
            $level = Level::firstWhere('slug', $slug);
            $title = "Kosakata {$level?->name}";

            if ($level === null || Unit::where('level_id', $level->id)->where('title', $title)->exists()) {
                $this->command?->warn("Level \"{$slug}\" dilewati (tidak ada, atau kosakatanya sudah terisi).");

                continue;
            }

            DB::transaction(function () use ($level, $title, $topics) {
                $unit = Unit::create([
                    'level_id' => $level->id,
                    'title' => $title,
                    'description' => 'Kata-kata penting beserta pelafalan dan contoh kalimatnya.',
                    'order' => (int) Unit::where('level_id', $level->id)->max('order') + 1,
                ]);

                $order = 0;
                foreach ($topics as $topic => $items) {
                    Lesson::create([
                        'unit_id' => $unit->id,
                        'title' => $topic,
                        'summary' => count($items).' kata: '.implode(', ', array_column(array_slice($items, 0, 3), 'text')).', …',
                        'order' => ++$order,
                        'is_published' => true,
                    ])->syncBlocks([
                        ['type' => 'vocabulary', 'data' => ['title' => $topic, 'items' => $items]],
                    ]);
                }
            });
        }
    }

    /** @return array<string, array<string, list<array<string, string>>>> slug level => topik => daftar kata */
    public static function words(): array
    {
        $words = [];
        $level = $topic = '';

        foreach (file(__DIR__.'/data/vocabulary.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $i => $line) {
            if ($i === 0) {
                continue; // keterangan format
            }
            if (str_starts_with($line, '@ ')) {
                $level = trim(substr($line, 2));
            } elseif (str_starts_with($line, '# ')) {
                $topic = trim(substr($line, 2));
            } else {
                $words[$level][$topic][] = array_combine(
                    ['text', 'phonetic', 'meaning', 'example', 'example_meaning'],
                    array_map(trim(...), explode('|', $line)),
                );
            }
        }

        return $words;
    }
}
