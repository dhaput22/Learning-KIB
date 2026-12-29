<?php

namespace Tests\Feature;

use App\Enums\BlockType;
use App\Enums\Role;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Levels\Pages\CreateLevel;
use App\Filament\Resources\Levels\Pages\EditLevel;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LessonBuilderTest extends TestCase
{
    use RefreshDatabase;

    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $guru = User::factory()->create();
        $guru->forceFill(['role' => Role::Guru])->save();
        $this->actingAs($guru);
        Filament::setCurrentPanel('admin');

        $level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);
        $this->unit = Unit::create(['level_id' => $level->id, 'title' => 'Unit 1 — Greetings']);
    }

    public function test_order_is_filled_automatically_per_group(): void
    {
        $second = Unit::create(['level_id' => $this->unit->level_id, 'title' => 'Unit 2']);
        $otherLevel = Level::create(['name' => 'Elementary', 'slug' => 'elementary']);
        $firstOfOther = Unit::create(['level_id' => $otherLevel->id, 'title' => 'Unit A']);

        $this->assertSame(1, $this->unit->order);
        $this->assertSame(2, $second->order);
        $this->assertSame(1, $firstOfOther->order);
        $this->assertSame(2, $otherLevel->order);
    }

    public function test_guru_can_create_level_with_generated_slug(): void
    {
        Livewire::test(CreateLevel::class)
            ->assertFormFieldDoesNotExist('slug')
            ->fillForm(['name' => 'Pre Intermediate'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('levels', ['name' => 'Pre Intermediate', 'slug' => 'pre-intermediate']);
    }

    public function test_level_with_same_name_gets_its_own_slug(): void
    {
        Livewire::test(CreateLevel::class)
            ->fillForm(['name' => 'Beginner'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('levels', ['slug' => 'beginner-2']);
    }

    public function test_renaming_level_keeps_its_slug(): void
    {
        $level = Level::where('slug', 'beginner')->firstOrFail();

        Livewire::test(EditLevel::class, ['record' => $level->getRouteKey()])
            ->fillForm(['name' => 'Starter'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('beginner', $level->fresh()->slug);
        $this->assertSame('Starter', $level->fresh()->name);
    }

    public function test_unit_list_renders(): void
    {
        Livewire::test(ListUnits::class)->assertCanSeeTableRecords([$this->unit]);
    }

    public function test_guru_can_create_lesson_with_blocks_in_order(): void
    {
        Livewire::test(CreateLesson::class)
            ->fillForm([
                'unit_id' => $this->unit->id,
                'title' => 'Saying hello',
                'is_published' => true,
                'content_blocks' => [
                    'a' => ['type' => 'text', 'data' => ['body' => '<p>Hello!</p>']],
                    'b' => ['type' => 'video', 'data' => ['url' => 'https://www.youtube.com/watch?v=abc123', 'caption' => null]],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lesson = Lesson::with('blocks')->sole();
        $this->assertSame(1, $lesson->order);
        $this->assertSame([BlockType::Text, BlockType::Video], $lesson->blocks->pluck('type')->all());
        $this->assertSame([1, 2], $lesson->blocks->pluck('order')->all());
        $this->assertSame('<p>Hello!</p>', $lesson->blocks[0]->content['body']);
    }

    public function test_video_block_rejects_non_youtube_or_bunny_links(): void
    {
        Livewire::test(CreateLesson::class)
            ->fillForm([
                'unit_id' => $this->unit->id,
                'title' => 'Bad video',
                'content_blocks' => [
                    'a' => ['type' => 'video', 'data' => ['url' => 'https://example.com/video.mp4']],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['content_blocks.a.data.url']);

        $this->assertDatabaseCount('lessons', 0);
    }

    public function test_editing_loads_and_resyncs_blocks(): void
    {
        $lesson = Lesson::create(['unit_id' => $this->unit->id, 'title' => 'Numbers']);
        $lesson->syncBlocks([
            ['type' => 'text', 'data' => ['body' => '<p>One</p>']],
            ['type' => 'text', 'data' => ['body' => '<p>Two</p>']],
        ]);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->assertSchemaStateSet(fn (array $state) => $this->assertCount(2, $state['content_blocks']) ?? [])
            ->fillForm(['title' => 'Numbers 1-10'])
            ->set('data.content_blocks', [
                'x' => ['type' => 'text', 'data' => ['body' => '<p>Two</p>']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $lesson->refresh()->load('blocks');
        $this->assertSame('Numbers 1-10', $lesson->title);
        $this->assertCount(1, $lesson->blocks);
        $this->assertSame('<p>Two</p>', $lesson->blocks[0]->content['body']);
    }

    public function test_video_block_rejects_youtube_links_that_cannot_be_embedded(): void
    {
        foreach ([
            'https://www.youtube.com/playlist?list=PL1234567890',
            'https://www.youtube.com/@channel',
        ] as $url) {
            Livewire::test(CreateLesson::class)
                ->fillForm([
                    'unit_id' => $this->unit->id,
                    'title' => 'Playlist',
                    'content_blocks' => [
                        'a' => ['type' => 'video', 'data' => ['url' => $url]],
                    ],
                ])
                ->call('create')
                ->assertHasFormErrors(['content_blocks.a.data.url']);
        }

        $this->assertDatabaseCount('lessons', 0);
    }
}
