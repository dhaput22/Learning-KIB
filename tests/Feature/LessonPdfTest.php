<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Lessons\LessonResource;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LessonPdfTest extends TestCase
{
    use RefreshDatabase;

    private Level $level;

    private User $siswa;

    private Lesson $lesson;

    private LessonBlock $block;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('local')->put('lessons/pdf/abc123.pdf', "%PDF-1.4\n%fake\n");

        $this->level = Level::create(['name' => 'Beginner', 'slug' => 'beginner']);
        $unit = Unit::create(['level_id' => $this->level->id, 'title' => 'Greetings']);
        $this->siswa = User::factory()->create(['level_id' => $this->level->id]);
        $this->lesson = Lesson::create(['unit_id' => $unit->id, 'title' => 'Hello', 'is_published' => true]);
        $this->lesson->syncBlocks([
            ['type' => 'pdf', 'data' => ['path' => 'lessons/pdf/abc123.pdf', 'original_name' => 'Materi Greetings.pdf', 'title' => null]],
        ]);
        $this->block = $this->lesson->blocks()->sole();
    }

    public function test_lesson_page_links_to_protected_pdf_route(): void
    {
        $this->actingAs($this->siswa)
            ->get(route('learn.lesson', $this->lesson))
            ->assertInertia(fn (Assert $page) => $page
                ->where('blocks.0.type', 'pdf')
                ->where('blocks.0.title', 'Materi Greetings')
                ->where('blocks.0.url', route('learn.pdf', [$this->lesson, $this->block]))
                ->where('blocks.0.download_url', route('learn.pdf', [$this->lesson, $this->block, 'download' => 1]))
            );
    }

    public function test_student_can_view_and_download_pdf(): void
    {
        $url = route('learn.pdf', [$this->lesson, $this->block]);

        $this->actingAs($this->siswa)->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="materi-greetings.pdf"');

        $this->actingAs($this->siswa)->get($url.'?download=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="materi-greetings.pdf"');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('learn.pdf', [$this->lesson, $this->block]))->assertRedirect(route('login'));
    }

    public function test_student_of_other_level_cannot_open_pdf(): void
    {
        $other = Level::create(['name' => 'Elementary', 'slug' => 'elementary']);
        $student = User::factory()->create(['level_id' => $other->id]);

        $this->actingAs($student)->get(route('learn.pdf', [$this->lesson, $this->block]))->assertNotFound();
    }

    public function test_pdf_of_unpublished_lesson_is_hidden_from_students_but_not_staff(): void
    {
        $this->lesson->update(['is_published' => false]);
        $url = route('learn.pdf', [$this->lesson, $this->block]);

        $this->actingAs($this->siswa)->get($url)->assertNotFound();

        $guru = User::factory()->create()->forceFill(['role' => Role::Guru]);
        $guru->save();
        $this->actingAs($guru)->get($url)->assertOk();
    }

    public function test_block_must_belong_to_the_lesson_and_be_a_pdf(): void
    {
        $otherLesson = Lesson::create(['unit_id' => $this->lesson->unit_id, 'title' => 'Other', 'is_published' => true]);
        $otherLesson->syncBlocks([['type' => 'text', 'data' => ['body' => '<p>Hi</p>']]]);

        $this->actingAs($this->siswa)
            ->get(route('learn.pdf', [$otherLesson, $this->block]))
            ->assertNotFound();

        $this->actingAs($this->siswa)
            ->get(route('learn.pdf', [$otherLesson, $otherLesson->blocks()->sole()]))
            ->assertNotFound();
    }

    public function test_teacher_can_open_lesson_editor_with_private_pdf(): void
    {
        $guru = User::factory()->create()->forceFill(['role' => Role::Guru]);
        $guru->save();

        $this->actingAs($guru)
            ->get(LessonResource::getUrl('edit', ['record' => $this->lesson]))
            ->assertOk()
            ->assertSee('File PDF');
    }

    public function test_pdf_files_are_not_reachable_from_public_storage(): void
    {
        $this->assertFalse(Storage::disk('public')->exists('lessons/pdf/abc123.pdf'));
        $this->assertTrue(Storage::disk('local')->exists('lessons/pdf/abc123.pdf'));
    }

    public function test_pdf_link_keeps_working_after_the_lesson_is_edited(): void
    {
        $url = route('learn.pdf', [$this->lesson, $this->block]);

        $this->lesson->syncBlocks([
            ['type' => 'text', 'data' => ['body' => '<p>Intro</p>']],
            ['type' => 'pdf', 'data' => ['path' => 'lessons/pdf/abc123.pdf', 'original_name' => 'Materi Greetings.pdf', 'title' => 'Judul baru']],
        ]);

        $this->actingAs($this->siswa)->get($url)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="judul-baru.pdf"');
        $this->assertSame(['text', 'pdf'], $this->lesson->blocks()->get()->map(fn (LessonBlock $b) => $b->type->value)->all());
    }

    public function test_replaced_pdf_gets_a_new_link_so_browsers_do_not_show_the_cached_file(): void
    {
        Storage::disk('local')->put('lessons/pdf/new456.pdf', "%PDF-1.4\n%new\n");

        $this->lesson->syncBlocks([
            ['type' => 'pdf', 'data' => ['path' => 'lessons/pdf/new456.pdf', 'original_name' => 'Baru.pdf', 'title' => null]],
        ]);

        $this->assertNotSame($this->block->id, $this->lesson->blocks()->sole()->id);
    }

    public function test_duplicated_pdf_blocks_are_both_kept(): void
    {
        $pdf = ['type' => 'pdf', 'data' => ['path' => 'lessons/pdf/abc123.pdf', 'original_name' => 'Materi Greetings.pdf', 'title' => null]];

        $this->lesson->syncBlocks([$pdf, $pdf]);

        $this->assertSame(2, $this->lesson->blocks()->count());
        $this->assertModelExists($this->block);
    }
}
