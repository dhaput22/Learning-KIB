<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Berkas lesson ikut terhapus bersama lesson-nya. */
class LessonFilesTest extends TestCase
{
    use RefreshDatabase;

    private Level $level;

    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);
        $this->unit = Unit::create(['level_id' => $this->level->id, 'title' => 'Greetings']);
    }

    private function lessonWithFiles(string $name): Lesson
    {
        Storage::disk('public')->put("lessons/images/{$name}.webp", 'x');
        Storage::disk('public')->put("lessons/audio/{$name}.mp3", 'x');
        Storage::disk('public')->put("lessons/vocabulary/{$name}.mp3", 'x');
        Storage::disk('local')->put("lessons/pdf/{$name}.pdf", 'x');

        $lesson = Lesson::create(['unit_id' => $this->unit->id, 'title' => $name]);
        $lesson->syncBlocks([
            ['type' => 'text', 'data' => ['body' => '<p>Hi</p>']],
            ['type' => 'image', 'data' => ['path' => "lessons/images/{$name}.webp"]],
            ['type' => 'audio', 'data' => ['path' => "lessons/audio/{$name}.mp3"]],
            ['type' => 'vocabulary', 'data' => ['items' => [
                ['text' => 'hello', 'meaning' => 'halo', 'audio' => "lessons/vocabulary/{$name}.mp3"],
                ['text' => 'bye', 'meaning' => 'dadah', 'audio' => null],
            ]]],
            ['type' => 'pdf', 'data' => ['path' => "lessons/pdf/{$name}.pdf"]],
        ]);

        return $lesson;
    }

    /** @return list<string> */
    private function files(): array
    {
        return [...Storage::disk('public')->allFiles(), ...Storage::disk('local')->allFiles()];
    }

    public function test_deleting_a_lesson_removes_only_its_own_files(): void
    {
        $first = $this->lessonWithFiles('first');
        $this->lessonWithFiles('second');

        $first->delete();

        $this->assertSame([
            'lessons/audio/second.mp3',
            'lessons/images/second.webp',
            'lessons/vocabulary/second.mp3',
            'lessons/pdf/second.pdf',
        ], $this->files());
    }

    public function test_file_that_another_lesson_still_uses_is_kept(): void
    {
        $first = $this->lessonWithFiles('first');
        $copy = Lesson::create(['unit_id' => $this->unit->id, 'title' => 'copy']);
        $copy->syncBlocks([['type' => 'image', 'data' => ['path' => 'lessons/images/first.webp']]]);

        $first->delete();

        $this->assertSame(['lessons/images/first.webp'], $this->files());
    }

    public function test_deleting_a_unit_or_level_removes_the_files_of_its_lessons(): void
    {
        $this->lessonWithFiles('first');
        $this->unit->delete();
        $this->assertSame([], $this->files());

        $this->unit = Unit::create(['level_id' => $this->level->id, 'title' => 'Numbers']);
        $this->lessonWithFiles('second');
        $this->level->delete();
        $this->assertSame([], $this->files());
        $this->assertDatabaseCount('lessons', 0);
    }

    public function test_paths_outside_the_lesson_folder_are_never_deleted(): void
    {
        Storage::disk('public')->put('quizzes/audio/soal.mp3', 'x');
        Storage::disk('public')->put('other.webp', 'x');
        $lesson = Lesson::create(['unit_id' => $this->unit->id, 'title' => 'odd']);
        $lesson->syncBlocks([
            ['type' => 'audio', 'data' => ['path' => 'quizzes/audio/soal.mp3']],
            ['type' => 'image', 'data' => ['path' => 'lessons/../other.webp']],
        ]);

        $lesson->delete();

        $this->assertSame(['other.webp', 'quizzes/audio/soal.mp3'], $this->files());
    }
}
