<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class VocabularyTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $level = Level::create(['name' => 'Beginner']);
        $this->unit = Unit::create(['level_id' => $level->id, 'title' => 'Greetings']);
        $this->siswa = User::factory()->create(['level_id' => $level->id]);
    }

    private function lessonWith(string $word, ?Unit $unit = null, bool $published = true): Lesson
    {
        $lesson = Lesson::create(['unit_id' => ($unit ?? $this->unit)->id, 'title' => "Lesson {$word}", 'is_published' => $published]);
        $lesson->syncBlocks([['type' => 'vocabulary', 'data' => ['title' => null, 'items' => [
            ['text' => $word, 'meaning' => 'arti', 'audio' => 'lessons/vocabulary/a.mp3'],
            ['text' => '', 'meaning' => 'kosong'],
        ]]]]);

        return $lesson;
    }

    public function test_guru_can_add_vocabulary_block(): void
    {
        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();
        $this->actingAs($guru);
        Filament::setCurrentPanel('admin');

        Livewire::test(CreateLesson::class)
            ->fillForm(['title' => 'Hello', 'unit_id' => $this->unit->id])
            ->set('data.content_blocks', [
                'b1' => ['type' => 'vocabulary', 'data' => ['title' => null, 'items' => [
                    'i1' => ['text' => 'Hello', 'meaning' => 'Halo', 'phonetic' => '/həˈloʊ/', 'audio' => []],
                ]]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $items = Lesson::sole()->blocks()->sole()->content['items'];
        $this->assertSame('Hello', array_values($items)[0]['text']);
    }

    public function test_lesson_shows_vocabulary_and_skips_empty_words(): void
    {
        $this->actingAs($this->siswa)
            ->get(route('learn.lesson', $this->lessonWith('Hello')))
            ->assertInertia(fn (Assert $page) => $page
                ->where('blocks.0.type', 'vocabulary')
                ->where('blocks.0.title', 'Kosakata')
                ->has('blocks.0.items', 1)
                ->where('blocks.0.items.0.text', 'Hello')
                ->where('blocks.0.items.0.phonetic', null)
                ->where('blocks.0.items.0.audio_url', fn (string $url) => str_ends_with($url, 'lessons/vocabulary/a.mp3')));
    }

    public function test_vocabulary_page_only_contains_published_words_of_own_level(): void
    {
        $other = Unit::create(['level_id' => Level::create(['name' => 'Advanced'])->id, 'title' => 'Other']);
        $this->lessonWith('Hello');
        $this->lessonWith('Draft', published: false);
        $this->lessonWith('Advanced', $other);

        $this->actingAs($this->siswa)->get(route('vocabulary'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('vocabulary')
                ->has('groups', 1)
                ->where('groups.0.items.0.text', 'Hello'));

        $this->siswa->update(['level_id' => null]);
        $this->actingAs($this->siswa->fresh())->get(route('vocabulary'))
            ->assertInertia(fn (Assert $page) => $page->has('groups', 0));
    }
}
