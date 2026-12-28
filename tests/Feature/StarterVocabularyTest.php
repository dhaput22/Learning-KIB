<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\StarterVocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StarterVocabularyTest extends TestCase
{
    use RefreshDatabase;

    public function test_word_list_is_complete_and_unique(): void
    {
        $words = StarterVocabularySeeder::words();
        $this->assertSame(['beginner', 'elementary', 'intermediate'], array_keys($words));

        $all = [];
        foreach ($words as $topics) {
            $this->assertCount(5, $topics);
            foreach ($topics as $items) {
                $this->assertCount(10, $items);
                foreach ($items as $item) {
                    $this->assertNotContains('', $item, $item['text']);
                    $this->assertMatchesRegularExpression('#^/.+/$#u', $item['phonetic']);
                    $all[] = $item['text'];
                }
            }
        }
        $this->assertSame($all, array_values(array_unique($all)));
    }

    public function test_seeder_can_run_twice_without_touching_teacher_edits(): void
    {
        $level = Level::create(['name' => 'Beginner']);
        Level::create(['name' => 'Elementary']);
        $existing = Unit::create(['level_id' => $level->id, 'title' => 'Greetings']);

        $this->seed(StarterVocabularySeeder::class);
        $this->assertSame(10, Lesson::count()); // Intermediate tidak ada → dilewati
        $unit = Unit::firstWhere('title', 'Kosakata Beginner');
        $this->assertGreaterThan($existing->order, $unit->order);

        $unit->lessons()->first()->update(['title' => 'Diubah guru']);
        $this->seed(StarterVocabularySeeder::class);
        $this->assertSame(10, Lesson::count());
        $this->assertDatabaseHas('lessons', ['title' => 'Diubah guru']);

        $this->actingAs(User::factory()->create(['level_id' => $level->id]))->get(route('vocabulary'))
            ->assertInertia(fn (Assert $page) => $page->has('groups', 5)->has('groups.1.items', 10));
    }
}
