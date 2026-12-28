<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/** Contoh materi untuk demo & development. Aman dijalankan ulang. */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $level = Level::firstOrCreate(['slug' => 'beginner'], ['name' => 'Beginner']);
        $unit = Unit::firstOrCreate(
            ['level_id' => $level->id, 'title' => 'Unit 1 — Greetings'],
            ['description' => 'Menyapa dan memperkenalkan diri.'],
        );

        if ($unit->lessons()->exists()) {
            return;
        }

        $hello = Lesson::create([
            'unit_id' => $unit->id,
            'title' => 'Saying hello',
            'summary' => 'Cara menyapa orang dalam bahasa Inggris.',
            'is_published' => true,
        ]);
        $hello->syncBlocks([
            ['type' => 'text', 'data' => ['body' => '<h2>Greetings</h2><p>Kita bisa menyapa dengan <strong>Hello</strong> atau <strong>Hi</strong>. Untuk situasi formal, gunakan:</p><ul><li><strong>Good morning</strong> — pagi</li><li><strong>Good afternoon</strong> — siang/sore</li><li><strong>Good evening</strong> — malam</li></ul><blockquote>Tip: "Good night" dipakai saat berpisah atau mau tidur, bukan untuk menyapa.</blockquote>']],
            ['type' => 'vocabulary', 'data' => ['title' => 'Kosakata sapaan', 'items' => [
                ['text' => 'Good morning', 'phonetic' => '/ɡʊd ˈmɔːr.nɪŋ/', 'meaning' => 'Selamat pagi', 'example' => 'Good morning, Mr. Budi.', 'example_meaning' => 'Selamat pagi, Pak Budi.'],
                ['text' => 'Good evening', 'phonetic' => '/ɡʊd ˈiːv.nɪŋ/', 'meaning' => 'Selamat malam (saat bertemu)', 'example' => 'Good evening, everyone.', 'example_meaning' => 'Selamat malam, semuanya.'],
                ['text' => 'See you tomorrow', 'phonetic' => '/siː juː təˈmɑːr.oʊ/', 'meaning' => 'Sampai jumpa besok'],
            ]]],
            ['type' => 'video', 'data' => ['url' => 'https://www.youtube.com/watch?v=gVIFEVLzP4o', 'caption' => 'Contoh video (YouTube)']],
        ]);

        $intro = Lesson::create([
            'unit_id' => $unit->id,
            'title' => 'Introducing yourself',
            'summary' => 'My name is…, I am from…',
            'is_published' => true,
        ]);
        $intro->syncBlocks([
            ['type' => 'text', 'data' => ['body' => '<p>Pola kalimat untuk memperkenalkan diri:</p><table><tr><th>Pola</th><th>Contoh</th></tr><tr><td>My name is …</td><td>My name is Rina.</td></tr><tr><td>I am from …</td><td>I am from Bandung.</td></tr><tr><td>I am … years old</td><td>I am 15 years old.</td></tr></table>']],
        ]);

        $quiz = Quiz::create([
            'unit_id' => $unit->id,
            'title' => 'Kuis Unit 1 — Greetings',
            'passing_score' => 70,
            'is_published' => true,
        ]);
        $quiz->questions()->createMany([
            ['type' => 'multiple_choice', 'prompt' => 'Jam 8 pagi, kamu bertemu guru. Sapaan yang tepat adalah…', 'options' => ['choices' => ['Good night', 'Good morning', 'Good evening']], 'answer' => ['index' => 1], 'explanation' => 'Pagi hari → Good morning.', 'order' => 1],
            ['type' => 'true_false', 'prompt' => '"Good night" dipakai untuk menyapa saat bertemu di malam hari.', 'answer' => ['value' => false], 'explanation' => 'Untuk menyapa di malam hari gunakan "Good evening". "Good night" untuk berpisah.', 'order' => 2],
            ['type' => 'fill_blank', 'prompt' => 'My ___ is Rina.', 'answer' => ['accepted' => ['name']], 'explanation' => 'My name is … = Nama saya …', 'order' => 3],
            ['type' => 'matching', 'prompt' => 'Jodohkan sapaan dengan waktunya.', 'options' => ['left' => ['Good morning', 'Good afternoon', 'Good evening'], 'right' => ['malam', 'pagi', 'siang']], 'answer' => ['pairs' => [['left' => 'Good morning', 'right' => 'pagi'], ['left' => 'Good afternoon', 'right' => 'siang'], ['left' => 'Good evening', 'right' => 'malam']]], 'order' => 4],
        ]);

        $hello->syncBlocks([
            ...$hello->blocksForBuilder(),
            ['type' => 'quiz', 'data' => ['quiz_id' => $quiz->id]],
        ]);
    }
}
