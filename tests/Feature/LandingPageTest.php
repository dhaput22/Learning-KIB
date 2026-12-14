<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_landing_with_published_lesson_counts_only(): void
    {
        $level = Level::create(['name' => 'Beginner', 'slug' => 'beginner', 'description' => 'Untuk pemula']);
        $unit = Unit::create(['level_id' => $level->id, 'title' => 'Unit 1']);
        Unit::create(['level_id' => $level->id, 'title' => 'Unit kosong']);
        Lesson::create(['unit_id' => $unit->id, 'title' => 'Terbit', 'is_published' => true]);
        Lesson::create(['unit_id' => $unit->id, 'title' => 'Draf', 'is_published' => false]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->has('levels', 1)
                ->where('levels.0.name', 'Beginner')
                ->where('levels.0.units', 1)
                ->where('levels.0.lessons', 1)
            );
    }

    public function test_logged_in_student_can_still_open_landing(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk();
    }
}
